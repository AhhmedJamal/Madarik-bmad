<?php

use App\Models\Account;
use App\Models\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('lists notifications ordered latest first with accurate unread_count and strict account isolation', function () {
    $parentA = Account::create([
        'username' => 'notif_a',
        'phone' => '+966501119201',
        'password' => 'secret1234',
        'role' => 'parent',
        'status' => 'active',
    ]);
    $parentB = Account::create([
        'username' => 'notif_b',
        'phone' => '+966501119202',
        'password' => 'secret1234',
        'role' => 'parent',
        'status' => 'active',
    ]);

    $n1 = Notification::create([
        'account_id' => $parentA->id,
        'type' => 'badge_awarded',
        'title' => 'إشعار قديم',
        'body' => 'محتوى 1',
        'read_at' => now()->subDay(),
    ]);
    $n2 = Notification::create([
        'account_id' => $parentA->id,
        'type' => 'badge_awarded',
        'title' => 'إشعار حديث',
        'body' => 'محتوى 2',
        'read_at' => null,
    ]);
    Notification::create([
        'account_id' => $parentB->id,
        'type' => 'badge_awarded',
        'title' => 'إشعار حساب آخر',
        'body' => 'محتوى آخر',
        'read_at' => null,
    ]);

    $this->getJson('/api/v1/notifications')->assertStatus(401);

    $tokenA = $parentA->createToken('a')->plainTextToken;

    $this->withToken($tokenA)
        ->getJson('/api/v1/notifications')
        ->assertOk()
        ->assertJsonPath('data.unread_count', 1)
        ->assertJsonCount(2, 'data.notifications')
        ->assertJsonPath('data.notifications.0.id', $n2->id)
        ->assertJsonPath('data.notifications.0.is_read', false)
        ->assertJsonPath('data.notifications.1.id', $n1->id)
        ->assertJsonPath('data.notifications.1.is_read', true);
});

test('marks single notification and all notifications as read while blocking cross-account access', function () {
    $parentA = Account::create([
        'username' => 'notif_m_a',
        'phone' => '+966501119203',
        'password' => 'secret1234',
        'role' => 'parent',
        'status' => 'active',
    ]);
    $parentB = Account::create([
        'username' => 'notif_m_b',
        'phone' => '+966501119204',
        'password' => 'secret1234',
        'role' => 'parent',
        'status' => 'active',
    ]);

    $nA1 = Notification::create([
        'account_id' => $parentA->id,
        'type' => 'badge_awarded',
        'title' => 'إشعار 1',
        'body' => 'نص 1',
    ]);
    $nA2 = Notification::create([
        'account_id' => $parentA->id,
        'type' => 'badge_awarded',
        'title' => 'إشعار 2',
        'body' => 'نص 2',
    ]);
    $nB = Notification::create([
        'account_id' => $parentB->id,
        'type' => 'badge_awarded',
        'title' => 'إشعار ب',
        'body' => 'نص ب',
    ]);

    $tokenA = $parentA->createToken('a')->plainTextToken;

    // Cross-account mark-as-read rejected with 403
    $this->withToken($tokenA)
        ->patchJson("/api/v1/notifications/{$nB->id}/read")
        ->assertStatus(403);

    // Mark single notification read -> unread_count becomes 1
    $this->withToken($tokenA)
        ->patchJson("/api/v1/notifications/{$nA1->id}/read")
        ->assertOk()
        ->assertJsonPath('data.notification.is_read', true)
        ->assertJsonPath('data.unread_count', 1);

    expect($nA1->fresh()->read_at)->not->toBeNull();
    expect($nA2->fresh()->read_at)->toBeNull();

    // Mark all as read -> unread_count becomes 0, nB untouched
    $this->withToken($tokenA)
        ->patchJson('/api/v1/notifications/read-all')
        ->assertOk()
        ->assertJsonPath('data.unread_count', 0);

    expect($nA2->fresh()->read_at)->not->toBeNull();
    expect($nB->fresh()->read_at)->toBeNull();
});
