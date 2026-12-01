<?php

use App\Models\Account;
use App\Models\OtpVerification;
use App\Services\Auth\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('registers a new account, issues a hashed one-time OTP, and verifies it to issue a Sanctum token', function () {
    $response = $this->postJson('/api/v1/auth/register', [
        'username' => 'amal_parent',
        'phone' => '+966 50 123 4567',
        'password' => 'secret1234',
        'password_confirmation' => 'secret1234',
    ]);

    $response->assertCreated()
        ->assertJson([
            'success' => true,
            'data' => [
                'username' => 'amal_parent',
                'phone' => '+966501234567',
                'role' => 'free_client',
            ],
        ]);

    $account = Account::where('phone', '+966501234567')->firstOrFail();
    expect($account->phone_verified_at)->toBeNull();
    expect(Hash::check('secret1234', $account->password))->toBeTrue();

    // Issue a known OTP via OtpService to test consumption & token issuance
    $otp = app(OtpService::class)->issue('+966501234567', 'register');

    $verify = $this->postJson('/api/v1/auth/verify-otp', [
        'phone' => '+966501234567',
        'code' => $otp,
        'purpose' => 'register',
    ]);

    $verify->assertOk()
        ->assertJson(['success' => true])
        ->assertJsonStructure(['data' => ['token', 'account' => ['id', 'username', 'phone', 'role']]]);

    expect($account->fresh()->phone_verified_at)->not->toBeNull();

    // Reusing the same OTP must fail (single-use)
    $reuse = $this->postJson('/api/v1/auth/verify-otp', [
        'phone' => '+966501234567',
        'code' => $otp,
        'purpose' => 'register',
    ]);

    $reuse->assertStatus(422)
        ->assertJson(['success' => false]);
});

test('strictly rejects +972 and 00972 phone numbers before creating any account or OTP', function (string $blockedPhone) {
    $response = $this->postJson('/api/v1/auth/register', [
        'username' => 'blocked_user',
        'phone' => $blockedPhone,
        'password' => 'secret1234',
        'password_confirmation' => 'secret1234',
    ]);

    $response->assertStatus(422)
        ->assertJson([
            'success' => false,
            'errors' => [
                'phone' => ['عذراً، أرقام الهواتف التي تبدأ بـ +972 غير مسموح بها.'],
            ],
        ]);

    expect(Account::count())->toBe(0);
    expect(OtpVerification::count())->toBe(0);
})->with(['+972501234567', '+972 50 123 4567', '00972501234567']);

test('rejects duplicate phone numbers with 422', function () {
    Account::create([
        'username' => 'existing_user',
        'phone' => '+966501111111',
        'password' => 'secret1234',
        'role' => 'free_client',
        'status' => 'active',
    ]);

    $response = $this->postJson('/api/v1/auth/register', [
        'username' => 'new_user',
        'phone' => '+966501111111',
        'password' => 'secret1234',
        'password_confirmation' => 'secret1234',
    ]);

    $response->assertStatus(422)
        ->assertJsonStructure(['errors' => ['phone']]);
});

test('rejects expired OTP codes', function () {
    Account::create([
        'username' => 'expired_otp_user',
        'phone' => '+966502222222',
        'password' => 'secret1234',
        'role' => 'free_client',
        'status' => 'active',
    ]);

    $otp = app(OtpService::class)->issue('+966502222222', 'register');
    OtpVerification::latest('id')->first()->update(['expires_at' => now()->subMinute()]);

    $response = $this->postJson('/api/v1/auth/verify-otp', [
        'phone' => '+966502222222',
        'code' => $otp,
        'purpose' => 'register',
    ]);

    $response->assertStatus(422)
        ->assertJson(['success' => false]);
});

test('enforces rate limiting on OTP endpoints returning 429', function () {
    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/v1/auth/verify-otp', [
            'phone' => '+966509999999',
            'code' => '123456',
        ]);
    }

    $throttled = $this->postJson('/api/v1/auth/verify-otp', [
        'phone' => '+966509999999',
        'code' => '123456',
    ]);

    $throttled->assertStatus(429);
});
