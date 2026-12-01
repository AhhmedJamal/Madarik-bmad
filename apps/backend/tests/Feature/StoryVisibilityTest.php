<?php

use App\Models\Account;
use App\Models\Child;
use App\Models\Package;
use App\Models\ReadingActivity;
use App\Models\Story;
use App\Models\Subscription;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function seedSampleStories(): array
{
    $free = Story::create([
        'code' => 'STORY-0001',
        'title' => 'العصفور والغيمة',
        'thumbnail_key' => 't1.jpg',
        'cover_photo_key' => 'c1.jpg',
        'access_type' => 'free',
        'age_group' => '5-9',
        'level_name' => 'المستوى 1',
        'outcome_name' => 'المفردات',
        'indicator_name' => 'المعنى',
        'is_active' => true,
    ]);
    $paidMatching = Story::create([
        'code' => 'STORY-0002',
        'title' => 'رحلة النجوم',
        'thumbnail_key' => 't2.jpg',
        'cover_photo_key' => 'c2.jpg',
        'access_type' => 'paid',
        'age_group' => '5-9',
        'level_name' => 'المستوى 1',
        'outcome_name' => 'الفهم',
        'indicator_name' => 'الفكرة',
        'is_active' => true,
    ]);
    $paidOtherGroup = Story::create([
        'code' => 'STORY-0003',
        'title' => 'المكتبة القديمة',
        'thumbnail_key' => 't3.jpg',
        'cover_photo_key' => 'c3.jpg',
        'access_type' => 'paid',
        'age_group' => '10-12',
        'level_name' => 'المستوى 2',
        'outcome_name' => 'التحليل',
        'indicator_name' => 'الأحداث',
        'is_active' => true,
    ]);
    $inactive = Story::create([
        'code' => 'STORY-0004',
        'title' => 'قصة مخفية',
        'thumbnail_key' => 't4.jpg',
        'cover_photo_key' => 'c4.jpg',
        'access_type' => 'free',
        'age_group' => '5-9',
        'level_name' => 'المستوى 1',
        'outcome_name' => 'المفردات',
        'indicator_name' => 'المعنى',
        'is_active' => false,
    ]);

    return [$free, $paidMatching, $paidOtherGroup, $inactive];
}

test('free client sees free stories unlocked and paid stories locked', function () {
    seedSampleStories();

    $freeClient = Account::create([
        'username' => 'free_reader',
        'phone' => '+966501110001',
        'password' => 'secret1234',
        'role' => 'free_client',
        'status' => 'active',
    ]);
    $token = $freeClient->createToken('test')->plainTextToken;

    $res = $this->withToken($token)->getJson('/api/v1/stories');
    $res->assertOk()->assertJsonCount(3, 'data.stories');

    $stories = collect($res->json('data.stories'))->keyBy('code');
    expect($stories['STORY-0001']['is_locked'])->toBeFalse();
    expect($stories['STORY-0002']['is_locked'])->toBeTrue();
    expect($stories['STORY-0002']['upgrade_required'])->toBeTrue();
});

test('active subscriber sees paid stories in package age_groups unlocked regardless of child age and includes reading_status', function () {
    [$free, $paidMatching] = seedSampleStories();

    $parent = Account::create([
        'username' => 'sub_parent',
        'phone' => '+966501110002',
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
        'account_id' => $parent->id,
        'package_id' => $package->id,
        'status' => 'active',
        'starts_at' => now(),
        'ends_at' => now()->addDays(20),
    ]);
    // Child is 14 (13-15), but paid package is 5-9 (BD-10)
    $child = Child::create([
        'account_id' => $parent->id,
        'name' => 'خالد',
        'date_of_birth' => '2012-01-01',
        'gender' => 'male',
        'status' => 'active',
    ]);
    ReadingActivity::create([
        'account_id' => $parent->id,
        'child_id' => $child->id,
        'story_id' => $free->id,
        'status' => 'in_progress',
        'started_at' => now(),
    ]);

    $token = $parent->createToken('test')->plainTextToken;

    $res = $this->withToken($token)
        ->withHeader('X-Active-Child-Id', (string) $child->id)
        ->getJson('/api/v1/stories');

    $res->assertOk();
    $stories = collect($res->json('data.stories'))->keyBy('code');

    expect($stories['STORY-0001']['is_locked'])->toBeFalse();
    expect($stories['STORY-0001']['reading_status'])->toBe('in_progress');
    expect($stories['STORY-0002']['is_locked'])->toBeFalse();
    expect($stories['STORY-0002']['reading_status'])->toBe('not_started');
    expect($stories['STORY-0003']['is_locked'])->toBeTrue();
});

test('filters stories by level and search keyword', function () {
    seedSampleStories();

    $freeClient = Account::create([
        'username' => 'filter_reader',
        'phone' => '+966501110003',
        'password' => 'secret1234',
        'role' => 'free_client',
        'status' => 'active',
    ]);
    $token = $freeClient->createToken('test')->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/v1/stories?level='.urlencode('المستوى 2').'&q='.urlencode('المكتبة'))
        ->assertOk()
        ->assertJsonCount(1, 'data.stories')
        ->assertJsonPath('data.stories.0.code', 'STORY-0003');
});

test('rejects missing or cross-parent X-Active-Child-Id for parents', function () {
    $parentA = Account::create(['username' => 'st_a', 'phone' => '+966501110004', 'password' => 'secret1234', 'role' => 'parent', 'status' => 'active']);
    $parentB = Account::create(['username' => 'st_b', 'phone' => '+966501110005', 'password' => 'secret1234', 'role' => 'parent', 'status' => 'active']);
    $childB = Child::create(['account_id' => $parentB->id, 'name' => 'سارة', 'date_of_birth' => '2018-01-01', 'gender' => 'female', 'status' => 'active']);

    $tokenA = $parentA->createToken('a')->plainTextToken;

    $this->withToken($tokenA)->getJson('/api/v1/stories')->assertStatus(403);
    $this->withToken($tokenA)->withHeader('X-Active-Child-Id', (string) $childB->id)->getJson('/api/v1/stories')->assertStatus(403);
});
