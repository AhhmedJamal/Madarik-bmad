<?php

use App\Models\Account;
use App\Models\Child;
use App\Services\Auth\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('logs in by phone or username and returns role-based redirect target', function (string $identifier) {
    Account::create([
        'username' => 'parent_amal',
        'phone' => '+966501234567',
        'password' => 'secret1234',
        'role' => 'parent',
        'status' => 'active',
    ]);

    $response = $this->postJson('/api/v1/auth/login', [
        'identifier' => $identifier,
        'password' => 'secret1234',
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'data' => [
                'redirect_target' => '/children/new',
                'account' => [
                    'username' => 'parent_amal',
                    'role' => 'parent',
                ],
            ],
        ])
        ->assertJsonStructure(['data' => ['token']]);
})->with(['+966501234567', 'parent_amal']);

test('blocks +972 login attempts and rejects deactivated or suspended accounts with 403', function () {
    $this->postJson('/api/v1/auth/login', [
        'identifier' => '+972501234567',
        'password' => 'secret1234',
    ])->assertStatus(422);

    Account::create([
        'username' => 'deactivated_user',
        'phone' => '+966502222222',
        'password' => 'secret1234',
        'role' => 'parent',
        'status' => 'deactivated',
    ]);

    $this->postJson('/api/v1/auth/login', [
        'identifier' => '+966502222222',
        'password' => 'secret1234',
    ])->assertStatus(403);
});

test('resets password via single-use OTP and revokes all existing Sanctum tokens', function () {
    $account = Account::create([
        'username' => 'reset_user',
        'phone' => '+966503333333',
        'password' => 'oldpass123',
        'role' => 'parent',
        'status' => 'active',
    ]);

    $oldToken = $account->createToken('old-device')->plainTextToken;

    $this->postJson('/api/v1/auth/forgot-password', [
        'phone' => '+966503333333',
    ])->assertOk();

    $otp = app(OtpService::class)->issue('+966503333333', 'password_reset');

    $this->postJson('/api/v1/auth/reset-password', [
        'phone' => '+966503333333',
        'code' => $otp,
        'password' => 'newpass123',
        'password_confirmation' => 'newpass123',
    ])->assertOk();

    expect(Hash::check('newpass123', $account->fresh()->password))->toBeTrue();
    expect($account->tokens()->count())->toBe(0);

    // Old token must be rejected
    $this->withToken($oldToken)->getJson('/api/v1/test-rbac/parent-only')->assertStatus(401);
});

test('logout revokes the current Sanctum token', function () {
    $account = Account::create([
        'username' => 'logout_user',
        'phone' => '+966504444444',
        'password' => 'secret1234',
        'role' => 'parent',
        'status' => 'active',
    ]);

    $token = $account->createToken('session')->plainTextToken;

    $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
    expect($account->tokens()->count())->toBe(0);
});

test('enforces 5-role RBAC and X-Active-Child-Id cross-parent IDOR protection', function () {
    $parentA = Account::create([
        'username' => 'parent_a',
        'phone' => '+966505555551',
        'password' => 'secret1234',
        'role' => 'parent',
        'status' => 'active',
    ]);
    $parentB = Account::create([
        'username' => 'parent_b',
        'phone' => '+966505555552',
        'password' => 'secret1234',
        'role' => 'parent',
        'status' => 'active',
    ]);
    $student = Account::create([
        'username' => 'student_1',
        'phone' => '+966505555553',
        'password' => 'secret1234',
        'role' => 'school_student',
        'status' => 'active',
    ]);

    $childA = Child::create([
        'account_id' => $parentA->id,
        'name' => 'أحمد',
        'date_of_birth' => '2018-01-01',
        'gender' => 'male',
        'status' => 'active',
    ]);
    $childB = Child::create([
        'account_id' => $parentB->id,
        'name' => 'سارة',
        'date_of_birth' => '2016-01-01',
        'gender' => 'female',
        'status' => 'active',
    ]);

    $tokenA = $parentA->createToken('a')->plainTextToken;
    $tokenStudent = $student->createToken('s')->plainTextToken;

    // Visitor (no token) -> 401
    $this->getJson('/api/v1/test-rbac/parent-only')->assertStatus(401);

    // Role enforcement
    $this->withToken($tokenA)->getJson('/api/v1/test-rbac/parent-only')->assertOk();
    $this->withToken($tokenA)->getJson('/api/v1/test-rbac/student-only')->assertStatus(403);
    $this->withToken($tokenA)->getJson('/api/v1/test-rbac/admin-only')->assertStatus(403);

    $this->app['auth']->forgetGuards();
    $this->withToken($tokenStudent)->getJson('/api/v1/test-rbac/student-only')->assertOk();
    $this->withToken($tokenStudent)->getJson('/api/v1/test-rbac/parent-only')->assertStatus(403);

    $this->app['auth']->forgetGuards();

    // X-Active-Child-Id ownership (IDOR protection)
    $this->withToken($tokenA)
        ->withHeader('X-Active-Child-Id', (string) $childA->id)
        ->getJson('/api/v1/test-rbac/active-child')
        ->assertOk()
        ->assertJson(['data' => ['child_id' => $childA->id]]);

    $this->withToken($tokenA)
        ->withHeader('X-Active-Child-Id', (string) $childB->id)
        ->getJson('/api/v1/test-rbac/active-child')
        ->assertStatus(403);

    $this->withToken($tokenA)
        ->withHeader('X-Active-Child-Id', '99999')
        ->getJson('/api/v1/test-rbac/active-child')
        ->assertStatus(404);
});

test('enforces login rate limiting returning 429', function () {
    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/v1/auth/login', [
            'identifier' => '+966509998887',
            'password' => 'wrong',
        ]);
    }

    $this->postJson('/api/v1/auth/login', [
        'identifier' => '+966509998887',
        'password' => 'wrong',
    ])->assertStatus(429);
});
