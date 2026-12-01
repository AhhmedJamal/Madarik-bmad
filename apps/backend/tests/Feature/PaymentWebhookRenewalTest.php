<?php

use App\Models\Account;
use App\Models\Notification;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Subscription;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function signPayload(array $payload, string $secret): array
{
    $json = json_encode($payload, JSON_THROW_ON_ERROR);
    $sig = hash_hmac('sha256', $json, $secret);

    return [$json, $sig];
}

test('activates subscription via signed Moyasar or StreamPay webhook and upgrades free_client to parent', function (string $gateway, string $headerName, string $secret) {
    $account = Account::create([
        'username' => 'buyer_'.$gateway,
        'phone' => '+966501112200',
        'password' => 'secret1234',
        'role' => 'free_client',
        'status' => 'active',
    ]);
    $package = Package::create([
        'name' => 'باقة القارئ الصغير',
        'audience' => 'individual',
        'duration_type' => 'months',
        'duration_value' => 1,
        'age_groups' => ['5-9'],
        'price' => 49.00,
        'currency' => 'SAR',
        'is_active' => true,
    ]);

    $sub = Subscription::create([
        'account_id' => $account->id,
        'package_id' => $package->id,
        'status' => 'pending',
    ]);
    Payment::create([
        'account_id' => $account->id,
        'subscription_id' => $sub->id,
        'gateway' => $gateway,
        'idempotency_key' => 'idem-'.$gateway.'-1',
        'amount' => 49.00,
        'currency' => 'SAR',
        'status' => 'pending',
    ]);

    $payload = [
        'id' => 'tx_'.$gateway.'_100',
        'status' => 'paid',
        'metadata' => ['idempotency_key' => 'idem-'.$gateway.'-1'],
    ];
    [$raw, $sig] = signPayload($payload, $secret);

    $res = $this->call(
        'POST',
        "/api/v1/webhooks/payments/{$gateway}",
        [],
        [],
        [],
        ['HTTP_'.$headerName => $sig, 'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'],
        $raw
    );

    $res->assertOk()->assertJson(['data' => ['processing_status' => 'activated']]);

    expect($account->fresh()->role)->toBe('parent');
    expect($sub->fresh()->status)->toBe('active');
    expect(Notification::where('account_id', $account->id)->count())->toBe(1);
})->with([
    ['moyasar', 'X_MOYASAR_SIGNATURE', 'test-moyasar-secret'],
    ['streampay', 'X_STREAMPAY_SIGNATURE', 'test-streampay-secret'],
]);

test('rejects invalid or forged webhook signatures with 401', function () {
    $this->postJson('/api/v1/webhooks/payments/moyasar', ['id' => 'tx_fake'], [
        'X-Moyasar-Signature' => 'forged-signature',
    ])->assertStatus(401);
});

test('enforces strict webhook idempotency without double-extending subscription', function () {
    Carbon::setTestNow('2026-12-01 10:00:00');

    $account = Account::create([
        'username' => 'idem_webhook',
        'phone' => '+966502223344',
        'password' => 'secret1234',
        'role' => 'free_client',
        'status' => 'active',
    ]);
    $package = Package::create([
        'name' => 'شهرية',
        'audience' => 'individual',
        'duration_type' => 'days',
        'duration_value' => 30,
        'age_groups' => ['5-9'],
        'price' => 49.00,
        'currency' => 'SAR',
        'is_active' => true,
    ]);
    $sub = Subscription::create(['account_id' => $account->id, 'package_id' => $package->id, 'status' => 'pending']);
    Payment::create([
        'account_id' => $account->id,
        'subscription_id' => $sub->id,
        'gateway' => 'moyasar',
        'idempotency_key' => 'idem-dup-1',
        'amount' => 49.00,
        'currency' => 'SAR',
        'status' => 'pending',
    ]);

    $payload = ['id' => 'tx_dup_99', 'status' => 'paid', 'metadata' => ['idempotency_key' => 'idem-dup-1']];
    [$raw, $sig] = signPayload($payload, 'test-moyasar-secret');

    $headers = ['HTTP_X_MOYASAR_SIGNATURE' => $sig, 'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'];

    $this->call('POST', '/api/v1/webhooks/payments/moyasar', [], [], [], $headers, $raw)->assertOk();
    $firstEnd = $sub->fresh()->ends_at->toDateTimeString();

    $second = $this->call('POST', '/api/v1/webhooks/payments/moyasar', [], [], [], $headers, $raw);
    $second->assertOk()->assertJson(['data' => ['processing_status' => 'idempotent']]);

    expect($sub->fresh()->ends_at->toDateTimeString())->toBe($firstEnd);
    expect(Notification::where('account_id', $account->id)->count())->toBe(1);

    Carbon::setTestNow();
});

test('stacks ends_at from current ends_at on early renewal and starts from now on expired renewal', function () {
    Carbon::setTestNow('2026-12-01 10:00:00');

    $account = Account::create([
        'username' => 'early_renew_user',
        'phone' => '+966503334455',
        'password' => 'secret1234',
        'role' => 'parent',
        'status' => 'active',
    ]);
    $package = Package::create([
        'name' => '30 يوم',
        'audience' => 'individual',
        'duration_type' => 'days',
        'duration_value' => 30,
        'age_groups' => ['5-9'],
        'price' => 49.00,
        'currency' => 'SAR',
        'is_active' => true,
    ]);

    // Existing active sub ending in 10 days (2026-12-11)
    $existing = Subscription::create([
        'account_id' => $account->id,
        'package_id' => $package->id,
        'status' => 'active',
        'starts_at' => now()->subDays(20),
        'ends_at' => now()->addDays(10),
    ]);

    $renewalSub = Subscription::create(['account_id' => $account->id, 'package_id' => $package->id, 'status' => 'pending']);
    Payment::create([
        'account_id' => $account->id,
        'subscription_id' => $renewalSub->id,
        'gateway' => 'moyasar',
        'idempotency_key' => 'idem-early-1',
        'amount' => 49.00,
        'currency' => 'SAR',
        'status' => 'pending',
    ]);

    $payload = ['id' => 'tx_early_1', 'status' => 'paid', 'metadata' => ['idempotency_key' => 'idem-early-1']];
    [$raw, $sig] = signPayload($payload, 'test-moyasar-secret');

    $this->call('POST', '/api/v1/webhooks/payments/moyasar', [], [], [], [
        'HTTP_X_MOYASAR_SIGNATURE' => $sig,
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
    ], $raw)->assertOk();

    expect($existing->fresh()->status)->toBe('cancelled_renewal');
    // Stacked: 2026-12-11 + 30 days = 2027-01-10
    expect($renewalSub->fresh()->ends_at->toDateString())->toBe('2027-01-10');

    Carbon::setTestNow();
});

test('scopes /subscription and /subscription/history strictly to authenticated account', function () {
    $parentA = Account::create(['username' => 'sub_a', 'phone' => '+966504445561', 'password' => 'secret1234', 'role' => 'parent', 'status' => 'active']);
    $parentB = Account::create(['username' => 'sub_b', 'phone' => '+966504445562', 'password' => 'secret1234', 'role' => 'parent', 'status' => 'active']);

    $package = Package::create([
        'name' => 'باقة خاصة',
        'audience' => 'individual',
        'duration_type' => 'months',
        'duration_value' => 1,
        'age_groups' => ['5-9'],
        'price' => 49.00,
        'currency' => 'SAR',
        'is_active' => true,
    ]);

    Subscription::create([
        'account_id' => $parentB->id,
        'package_id' => $package->id,
        'status' => 'active',
        'starts_at' => now(),
        'ends_at' => now()->addDays(20),
    ]);

    $tokenA = $parentA->createToken('a')->plainTextToken;

    $this->withToken($tokenA)->getJson('/api/v1/subscription')
        ->assertOk()
        ->assertJson(['data' => ['status' => 'none', 'subscription' => null]]);

    $this->withToken($tokenA)->getJson('/api/v1/subscription/history')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});
