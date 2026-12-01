<?php

use App\Models\Account;
use App\Models\Child;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('lists only children belonging to the authenticated parent', function () {
    $parentA = Account::create(['username' => 'list_a', 'phone' => '+966501000001', 'password' => 'secret1234', 'role' => 'parent', 'status' => 'active']);
    $parentB = Account::create(['username' => 'list_b', 'phone' => '+966501000002', 'password' => 'secret1234', 'role' => 'parent', 'status' => 'active']);

    Child::create(['account_id' => $parentA->id, 'name' => 'أحمد', 'date_of_birth' => '2018-01-01', 'gender' => 'male', 'status' => 'active']);
    Child::create(['account_id' => $parentB->id, 'name' => 'سارة', 'date_of_birth' => '2016-01-01', 'gender' => 'female', 'status' => 'active']);

    $tokenA = $parentA->createToken('a')->plainTextToken;

    $this->withToken($tokenA)->getJson('/api/v1/children')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'أحمد')
        ->assertJsonPath('data.0.is_active', true);
});

test('toggles child status via PATCH, clears active selection if deactivated, and preserves record', function () {
    $parent = Account::create(['username' => 'tog_a', 'phone' => '+966501000003', 'password' => 'secret1234', 'role' => 'parent', 'status' => 'active']);
    $child = Child::create(['account_id' => $parent->id, 'name' => 'أحمد', 'date_of_birth' => '2018-01-01', 'gender' => 'male', 'status' => 'active', 'badges_count' => 3]);
    $parent->update(['last_active_child_id' => $child->id]);

    $token = $parent->createToken('a')->plainTextToken;

    $this->withToken($token)->patchJson("/api/v1/children/{$child->id}/status", ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    expect($parent->fresh()->last_active_child_id)->toBeNull();
    expect($child->fresh()->badges_count)->toBe(3);

    // Re-activate
    $this->withToken($token)->patchJson("/api/v1/children/{$child->id}/status", ['is_active' => true])
        ->assertOk()
        ->assertJsonPath('data.is_active', true);
});

test('switches to active child and rejects switching to inactive or cross-parent child', function () {
    $parentA = Account::create(['username' => 'sw_a', 'phone' => '+966501000004', 'password' => 'secret1234', 'role' => 'parent', 'status' => 'active']);
    $parentB = Account::create(['username' => 'sw_b', 'phone' => '+966501000005', 'password' => 'secret1234', 'role' => 'parent', 'status' => 'active']);

    $activeChild = Child::create(['account_id' => $parentA->id, 'name' => 'أحمد', 'date_of_birth' => '2018-01-01', 'gender' => 'male', 'status' => 'active']);
    $inactiveChild = Child::create(['account_id' => $parentA->id, 'name' => 'خالد', 'date_of_birth' => '2016-01-01', 'gender' => 'male', 'status' => 'deactivated']);
    $otherChild = Child::create(['account_id' => $parentB->id, 'name' => 'سارة', 'date_of_birth' => '2017-01-01', 'gender' => 'female', 'status' => 'active']);

    $tokenA = $parentA->createToken('a')->plainTextToken;

    // Valid switch
    $this->withToken($tokenA)->postJson("/api/v1/children/{$activeChild->id}/switch")
        ->assertOk()
        ->assertJson([
            'data' => [
                'id' => $activeChild->id,
                'name' => 'أحمد',
                'is_active' => true,
            ],
        ]);
    expect($parentA->fresh()->last_active_child_id)->toBe($activeChild->id);

    // Inactive child rejected
    $this->withToken($tokenA)->postJson("/api/v1/children/{$inactiveChild->id}/switch")
        ->assertStatus(422);

    // Cross-parent IDOR rejected
    $this->withToken($tokenA)->postJson("/api/v1/children/{$otherChild->id}/switch")
        ->assertStatus(403);
    $this->withToken($tokenA)->patchJson("/api/v1/children/{$otherChild->id}/status", ['is_active' => false])
        ->assertStatus(403);
});
