<?php

use App\Jobs\SendExpiryRemindersJob;
use App\Models\Account;
use App\Models\Notification;
use App\Models\Package;
use App\Models\Subscription;
use Carbon\Carbon;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

test('dispatches 7-day reminder once and sets reminded_7d_at without duplicates', function () {
    Carbon::setTestNow('2026-12-01 08:00:00');

    $account = Account::create(['username' => 'rem7', 'phone' => '+966501111101', 'password' => 'secret1234', 'role' => 'parent', 'status' => 'active']);
    $package = Package::create(['name' => 'باقة 7 أيام', 'audience' => 'individual', 'duration_type' => 'months', 'duration_value' => 1, 'age_groups' => ['5-9'], 'price' => 49, 'currency' => 'SAR', 'is_active' => true]);

    $sub = Subscription::create([
        'account_id' => $account->id,
        'package_id' => $package->id,
        'status' => 'active',
        'starts_at' => now()->subDays(23),
        'ends_at' => now()->addDays(7),
    ]);

    (new SendExpiryRemindersJob())->handle();
    expect($sub->fresh()->reminded_7d_at)->not->toBeNull();
    expect(Notification::where('account_id', $account->id)->where('type', 'subscription_reminder')->count())->toBe(1);

    // Re-run must not duplicate
    (new SendExpiryRemindersJob())->handle();
    expect(Notification::where('account_id', $account->id)->where('type', 'subscription_reminder')->count())->toBe(1);

    Carbon::setTestNow();
});

test('dispatches 3-day reminder once and sets reminded_3d_at without duplicates', function () {
    Carbon::setTestNow('2026-12-01 08:00:00');

    $account = Account::create(['username' => 'rem3', 'phone' => '+966501111102', 'password' => 'secret1234', 'role' => 'parent', 'status' => 'active']);
    $package = Package::create(['name' => 'باقة 3 أيام', 'audience' => 'individual', 'duration_type' => 'months', 'duration_value' => 1, 'age_groups' => ['5-9'], 'price' => 49, 'currency' => 'SAR', 'is_active' => true]);

    $sub = Subscription::create([
        'account_id' => $account->id,
        'package_id' => $package->id,
        'status' => 'active',
        'starts_at' => now()->subDays(27),
        'ends_at' => now()->addDays(3),
    ]);

    (new SendExpiryRemindersJob())->handle();
    expect($sub->fresh()->reminded_3d_at)->not->toBeNull();
    expect(Notification::where('account_id', $account->id)->where('type', 'subscription_reminder')->count())->toBe(1);

    (new SendExpiryRemindersJob())->handle();
    expect(Notification::where('account_id', $account->id)->where('type', 'subscription_reminder')->count())->toBe(1);

    Carbon::setTestNow();
});

test('expires due subscriptions, sets expired_notified_at once, and excludes lifetime', function () {
    Carbon::setTestNow('2026-12-01 08:00:00');

    $account = Account::create(['username' => 'exp0', 'phone' => '+966501111103', 'password' => 'secret1234', 'role' => 'parent', 'status' => 'active']);
    $package = Package::create(['name' => 'باقة منتهية', 'audience' => 'individual', 'duration_type' => 'months', 'duration_value' => 1, 'age_groups' => ['5-9'], 'price' => 49, 'currency' => 'SAR', 'is_active' => true]);
    $lifePkg = Package::create(['name' => 'مدى الحياة', 'audience' => 'individual', 'duration_type' => 'lifetime', 'duration_value' => null, 'age_groups' => ['5-9'], 'price' => 1299, 'currency' => 'SAR', 'is_active' => true]);

    $dueSub = Subscription::create([
        'account_id' => $account->id,
        'package_id' => $package->id,
        'status' => 'active',
        'starts_at' => now()->subDays(30),
        'ends_at' => now(),
    ]);
    $lifeSub = Subscription::create([
        'account_id' => $account->id,
        'package_id' => $lifePkg->id,
        'status' => 'lifetime',
        'starts_at' => now()->subDays(100),
        'ends_at' => null,
    ]);

    (new SendExpiryRemindersJob())->handle();
    expect($dueSub->fresh()->status)->toBe('expired');
    expect($dueSub->fresh()->expired_notified_at)->not->toBeNull();
    expect($lifeSub->fresh()->status)->toBe('lifetime');
    expect(Notification::where('account_id', $account->id)->where('type', 'subscription_expired')->count())->toBe(1);

    (new SendExpiryRemindersJob())->handle();
    expect(Notification::where('account_id', $account->id)->where('type', 'subscription_expired')->count())->toBe(1);

    Carbon::setTestNow();
});

test('schedules DailySubscriptionExpiryCommand at 08:00 AM and dispatches onto redis queue', function () {
    $events = collect(app(Schedule::class)->events());
    $match = $events->first(fn ($event) => str_contains($event->command ?? '', 'subscriptions:check-expiry'));

    expect($match)->not->toBeNull();
    expect($match->expression)->toBe('0 8 * * *');
    expect($match->timezone)->toBe('Asia/Riyadh');

    Queue::fake();
    $this->artisan('subscriptions:check-expiry')->assertSuccessful();
    Queue::assertPushedOn('default', SendExpiryRemindersJob::class, fn (SendExpiryRemindersJob $job) => $job->connection === 'redis');
});
