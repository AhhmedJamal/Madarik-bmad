<?php

use App\Models\Account;
use App\Models\Child;
use App\Services\Account\AccountLifecycleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('fetches and updates account profile via PATCH only and blocks +972', function () {
    $parent = Account::create([
        'username' => 'parent_set_1',
        'phone' => '+966501119101',
        'password' => 'secret1234',
        'role' => 'parent',
        'status' => 'active',
    ]);

    $token = $parent->createToken('web')->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/v1/account')
        ->assertOk()
        ->assertJsonPath('data.username', 'parent_set_1')
        ->assertJsonPath('data.phone', '+966501119101');

    // PUT must be rejected with 405
    $this->withToken($token)
        ->putJson('/api/v1/account', ['username' => 'new_name'])
        ->assertStatus(405);

    // +972 phone rejected with 422
    $this->withToken($token)
        ->patchJson('/api/v1/account', [
            'username' => 'parent_set_1',
            'phone' => '+972501234567',
        ])
        ->assertStatus(422);

    // Valid PATCH updates username and phone
    $this->withToken($token)
        ->patchJson('/api/v1/account', [
            'username' => 'parent_set_updated',
            'phone' => '+966501119109',
        ])
        ->assertOk()
        ->assertJsonPath('data.username', 'parent_set_updated')
        ->assertJsonPath('data.phone', '+966501119109');

    expect($parent->fresh()->username)->toBe('parent_set_updated');
});

test('updates password via PATCH, rejects wrong current password, and revokes other tokens', function () {
    $parent = Account::create([
        'username' => 'parent_pwd',
        'phone' => '+966501119102',
        'password' => 'oldsecret1',
        'role' => 'parent',
        'status' => 'active',
    ]);

    $activeToken = $parent->createToken('current-device')->plainTextToken;
    $otherToken = $parent->createToken('other-device')->plainTextToken;

    // PUT rejected
    $this->withToken($activeToken)
        ->putJson('/api/v1/account/password', [
            'current_password' => 'oldsecret1',
            'password' => 'newsecret123',
            'password_confirmation' => 'newsecret123',
        ])
        ->assertStatus(405);

    // Wrong current password -> 422
    $this->withToken($activeToken)
        ->patchJson('/api/v1/account/password', [
            'current_password' => 'wrongpass',
            'password' => 'newsecret123',
            'password_confirmation' => 'newsecret123',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['current_password']);

    // Valid PATCH updates hash, keeps current token, revokes other token
    $this->withToken($activeToken)
        ->patchJson('/api/v1/account/password', [
            'current_password' => 'oldsecret1',
            'password' => 'newsecret123',
            'password_confirmation' => 'newsecret123',
        ])
        ->assertOk();

    expect(Hash::check('newsecret123', $parent->fresh()->password))->toBeTrue();

    // Current token still works
    $this->withToken($activeToken)->getJson('/api/v1/account')->assertOk();

    $this->app['auth']->forgetGuards();

    // Other token is revoked -> 401
    $this->withToken($otherToken)->getJson('/api/v1/account')->assertStatus(401);
});

test('soft deactivates parent account, snapshots child statuses, revokes tokens, and restores snapshot on reactivation', function () {
    $parent = Account::create([
        'username' => 'parent_deact',
        'phone' => '+966501119103',
        'password' => 'secret1234',
        'role' => 'parent',
        'status' => 'active',
    ]);
    $activeChild = Child::create([
        'account_id' => $parent->id,
        'name' => 'طفل نشط',
        'date_of_birth' => '2017-01-01',
        'gender' => 'male',
        'status' => 'active',
    ]);
    $inactiveChild = Child::create([
        'account_id' => $parent->id,
        'name' => 'طفل معطل مسبقاً',
        'date_of_birth' => '2016-01-01',
        'gender' => 'female',
        'status' => 'deactivated',
    ]);
    $parent->update(['last_active_child_id' => $activeChild->id]);

    $student = Account::create([
        'username' => 'stu_deact',
        'phone' => '+966501119104',
        'password' => 'secret1234',
        'role' => 'school_student',
        'status' => 'active',
    ]);

    // school_student cannot deactivate via parent/free_client route
    $this->withToken($student->createToken('s')->plainTextToken)
        ->postJson('/api/v1/account/deactivate')
        ->assertStatus(403);

    $this->app['auth']->forgetGuards();

    $parentToken = $parent->createToken('p')->plainTextToken;
    $this->withToken($parentToken)
        ->postJson('/api/v1/account/deactivate')
        ->assertOk();

    $parent->refresh();
    $activeChild->refresh();
    $inactiveChild->refresh();

    expect($parent->status)->toBe('deactivated');
    expect($parent->last_active_child_id)->toBeNull();
    expect($activeChild->status)->toBe('deactivated');
    expect($activeChild->pre_parent_deactivation_status)->toBe('active');
    expect($inactiveChild->status)->toBe('deactivated');
    expect($inactiveChild->pre_parent_deactivation_status)->toBe('deactivated');

    // Tokens revoked -> 401
    $this->app['auth']->forgetGuards();
    $this->withToken($parentToken)->getJson('/api/v1/account')->assertStatus(401);

    // Reactivation restores prior per-child states accurately
    app(AccountLifecycleService::class)->reactivate($parent);

    $parent->refresh();
    $activeChild->refresh();
    $inactiveChild->refresh();

    expect($parent->status)->toBe('active');
    expect($activeChild->status)->toBe('active');
    expect($activeChild->pre_parent_deactivation_status)->toBeNull();
    expect($inactiveChild->status)->toBe('deactivated');
    expect($inactiveChild->pre_parent_deactivation_status)->toBeNull();
});
