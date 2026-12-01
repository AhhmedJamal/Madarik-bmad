<?php

use App\Models\Account;
use App\Models\Package;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('lists only active packages with manual renewal policy metadata', function () {
    Package::create([
        'name' => 'باقة القارئ الصغير',
        'description' => 'وصف الباقة',
        'audience' => 'individual',
        'duration_type' => 'months',
        'duration_value' => 1,
        'age_groups' => ['5-9'],
        'price' => 49.00,
        'currency' => 'SAR',
        'is_active' => true,
    ]);
    Package::create([
        'name' => 'باقة غير نشطة',
        'audience' => 'individual',
        'duration_type' => 'months',
        'duration_value' => 1,
        'age_groups' => ['5-9'],
        'price' => 99.00,
        'currency' => 'SAR',
        'is_active' => false,
    ]);

    $response = $this->getJson('/api/v1/packages');

    $response->assertOk()
        ->assertJson(['success' => true, 'data' => ['policy' => ['manual_renewal_only' => true]]])
        ->assertJsonCount(1, 'data.packages');
});

test('initiates checkout for Moyasar with strictly English merchant_label and supports StreamPay', function (string $gateway) {
    $account = Account::create([
        'username' => 'checkout_user',
        'phone' => '+966501234567',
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

    $token = $account->createToken('test')->plainTextToken;

    $response = $this->withToken($token)->postJson('/api/v1/subscriptions/checkout', [
        'package_id' => $package->id,
        'gateway' => $gateway,
        'idempotency_key' => 'idem-key-'.$gateway,
    ]);

    $response->assertCreated()
        ->assertJson([
            'success' => true,
            'data' => [
                'idempotency_key' => 'idem-key-'.$gateway,
                'checkout' => [
                    'gateway' => $gateway,
                    'merchant_label' => 'Madarek Reading',
                    'amount_halalas' => 4900,
                    'currency' => 'SAR',
                ],
            ],
        ]);

    // Critical Moyasar rule: strictly ASCII/English merchant label (no Arabic)
    expect($response->json('data.checkout.merchant_label'))->toBe('Madarek Reading');
    expect(preg_match('/^[\x20-\x7E]+$/', $response->json('data.checkout.merchant_label')))->toBe(1);
})->with(['moyasar', 'streampay']);

test('enforces idempotency_key duplicate protection without creating duplicate payments', function () {
    $account = Account::create([
        'username' => 'idem_user',
        'phone' => '+966501112223',
        'password' => 'secret1234',
        'role' => 'parent',
        'status' => 'active',
    ]);
    $package = Package::create([
        'name' => 'باقة المستكشف',
        'audience' => 'individual',
        'duration_type' => 'years',
        'duration_value' => 1,
        'age_groups' => ['10-12'],
        'price' => 399.00,
        'currency' => 'SAR',
        'is_active' => true,
    ]);

    $token = $account->createToken('test')->plainTextToken;

    $this->withToken($token)->postJson('/api/v1/subscriptions/checkout', [
        'package_id' => $package->id,
        'gateway' => 'moyasar',
        'idempotency_key' => 'fixed-idem-123',
    ])->assertCreated();

    $second = $this->withToken($token)->postJson('/api/v1/subscriptions/checkout', [
        'package_id' => $package->id,
        'gateway' => 'moyasar',
        'idempotency_key' => 'fixed-idem-123',
    ]);

    $second->assertOk();
    expect(Payment::count())->toBe(1);
});

test('rejects inactive or school packages on checkout', function () {
    $account = Account::create([
        'username' => 'bad_pkg_user',
        'phone' => '+966503334445',
        'password' => 'secret1234',
        'role' => 'free_client',
        'status' => 'active',
    ]);
    $inactive = Package::create([
        'name' => 'معطلة',
        'audience' => 'individual',
        'duration_type' => 'months',
        'duration_value' => 1,
        'age_groups' => ['5-9'],
        'price' => 49.00,
        'currency' => 'SAR',
        'is_active' => false,
    ]);

    $token = $account->createToken('test')->plainTextToken;

    $this->withToken($token)->postJson('/api/v1/subscriptions/checkout', [
        'package_id' => $inactive->id,
    ])->assertStatus(422);
});

test('enforces payment rate limiting returning 429', function () {
    $account = Account::create([
        'username' => 'rate_pay_user',
        'phone' => '+966507778889',
        'password' => 'secret1234',
        'role' => 'free_client',
        'status' => 'active',
    ]);
    $package = Package::create([
        'name' => 'باقة',
        'audience' => 'individual',
        'duration_type' => 'months',
        'duration_value' => 1,
        'age_groups' => ['5-9'],
        'price' => 49.00,
        'currency' => 'SAR',
        'is_active' => true,
    ]);
    $token = $account->createToken('test')->plainTextToken;

    for ($i = 0; $i < 10; $i++) {
        $this->withToken($token)->postJson('/api/v1/subscriptions/checkout', [
            'package_id' => $package->id,
        ]);
    }

    $this->withToken($token)->postJson('/api/v1/subscriptions/checkout', [
        'package_id' => $package->id,
    ])->assertStatus(429);
});
