<?php

use App\Models\Account;
use App\Models\Child;
use App\Models\Package;
use App\Models\Subscription;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createSubscribedParent(string $username = 'parent_child', string $phone = '+966501112233'): array
{
    $account = Account::create([
        'username' => $username,
        'phone' => $phone,
        'password' => 'secret1234',
        'role' => 'parent',
        'status' => 'active',
    ]);
    $package = Package::create([
        'name' => 'باقة 5-9',
        'audience' => 'individual',
        'duration_type' => 'months',
        'duration_value' => 1,
        'age_groups' => ['5-9'],
        'price' => 49,
        'currency' => 'SAR',
        'is_active' => true,
    ]);
    Subscription::create([
        'account_id' => $account->id,
        'package_id' => $package->id,
        'status' => 'active',
        'starts_at' => now(),
        'ends_at' => now()->addDays(30),
    ]);

    return [$account, $account->createToken('test')->plainTextToken];
}

test('allows unlimited children creation and computes dynamic age & age_group', function () {
    Carbon::setTestNow('2026-12-01');
    [$parent, $token] = createSubscribedParent();

    // Boundary age 5 (group 5-9)
    $this->withToken($token)->postJson('/api/v1/children', [
        'name' => 'أحمد',
        'date_of_birth' => '2021-12-01',
        'gender' => 'male',
    ])->assertCreated()->assertJson([
        'data' => [
            'child' => ['age' => 5, 'age_group' => '5-9'],
            'age_mismatch_warning' => null,
        ],
    ]);

    // Boundary age 15 (group 13-15 -> triggers mismatch warning against 5-9 package)
    $this->withToken($token)->postJson('/api/v1/children', [
        'name' => 'سارة',
        'date_of_birth' => '2011-12-01',
        'gender' => 'female',
    ])->assertCreated()->assertJson([
        'data' => [
            'child' => ['age' => 15, 'age_group' => '13-15'],
        ],
    ])->assertJsonPath('data.age_mismatch_warning', fn ($w) => is_string($w) && $w !== '');

    expect(Child::where('account_id', $parent->id)->count())->toBe(2);
    Carbon::setTestNow();
});

test('rejects duplicate child name for same parent but allows same name for different parent', function () {
    [, $tokenA] = createSubscribedParent('parent_a', '+966501112201');
    [, $tokenB] = createSubscribedParent('parent_b', '+966501112202');

    $this->withToken($tokenA)->postJson('/api/v1/children', [
        'name' => 'أحمد',
        'date_of_birth' => '2018-01-01',
        'gender' => 'male',
    ])->assertCreated();

    $this->withToken($tokenA)->postJson('/api/v1/children', [
        'name' => 'أحمد',
        'date_of_birth' => '2019-01-01',
        'gender' => 'male',
    ])->assertStatus(422)->assertJsonStructure(['errors' => ['name']]);

    $this->app['auth']->forgetGuards();
    $this->withToken($tokenB)->postJson('/api/v1/children', [
        'name' => 'أحمد',
        'date_of_birth' => '2018-01-01',
        'gender' => 'male',
    ])->assertCreated();
});

test('rejects DOB outside 5-15 age range with 422', function (string $dob) {
    Carbon::setTestNow('2026-12-01');
    [, $token] = createSubscribedParent('age_guard', '+966501112203');

    $this->withToken($token)->postJson('/api/v1/children', [
        'name' => 'خالد',
        'date_of_birth' => $dob,
        'gender' => 'male',
    ])->assertStatus(422)->assertJsonStructure(['errors' => ['date_of_birth']]);

    Carbon::setTestNow();
})->with(['2022-06-01', '2010-01-01', '2027-01-01']);

test('updates child via PATCH, recalculates dynamic age_group, and enforces cross-parent IDOR', function () {
    Carbon::setTestNow('2026-12-01');
    [$parentA, $tokenA] = createSubscribedParent('edit_a', '+966501112204');
    [$parentB, $tokenB] = createSubscribedParent('edit_b', '+966501112205');

    $child = Child::create([
        'account_id' => $parentA->id,
        'name' => 'ليلى',
        'date_of_birth' => '2018-01-01',
        'gender' => 'female',
        'status' => 'active',
    ]);

    // PUT must not be allowed (AD-2)
    $this->withToken($tokenA)->putJson("/api/v1/children/{$child->id}", [
        'name' => 'ليلى المعدلة',
    ])->assertStatus(405);

    // PATCH updates DOB -> age 11, group 10-12
    $this->withToken($tokenA)->patchJson("/api/v1/children/{$child->id}", [
        'name' => 'ليلى',
        'date_of_birth' => '2015-05-01',
    ])->assertOk()->assertJson([
        'data' => [
            'name' => 'ليلى',
            'age' => 11,
            'age_group' => '10-12',
        ],
    ]);

    // Cross-parent IDOR must return 403
    $this->app['auth']->forgetGuards();
    $this->withToken($tokenB)->patchJson("/api/v1/children/{$child->id}", [
        'name' => 'اختراق',
    ])->assertStatus(403);

    $this->withToken($tokenB)->getJson("/api/v1/children/{$child->id}")->assertStatus(403);

    Carbon::setTestNow();
});
