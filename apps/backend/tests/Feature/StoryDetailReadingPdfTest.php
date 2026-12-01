<?php

use App\Models\Account;
use App\Models\Child;
use App\Models\Package;
use App\Models\ReadingActivity;
use App\Models\Story;
use App\Models\StoryBlock;
use App\Models\Subscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('viewing story details does NOT create a reading_activities record', function () {
    $parent = Account::create(['username' => 'det_p', 'phone' => '+966501119001', 'password' => 'secret1234', 'role' => 'parent', 'status' => 'active']);
    $child = Child::create(['account_id' => $parent->id, 'name' => 'أحمد', 'date_of_birth' => '2018-01-01', 'gender' => 'male', 'status' => 'active']);
    $story = Story::create([
        'code' => 'STORY-0010',
        'title' => 'قصة مجانية',
        'thumbnail_key' => 't.jpg',
        'cover_photo_key' => 'c.jpg',
        'pdf_key' => 'stories/0010/story.pdf',
        'access_type' => 'free',
        'age_group' => '5-9',
        'level_name' => 'المستوى 1',
        'outcome_name' => 'المفردات',
        'indicator_name' => 'المعنى',
        'is_active' => true,
    ]);
    StoryBlock::create(['story_id' => $story->id, 'block_type' => 'text', 'content' => 'نص القصة', 'sort_order' => 1]);

    $token = $parent->createToken('test')->plainTextToken;

    $this->withToken($token)
        ->withHeader('X-Active-Child-Id', (string) $child->id)
        ->getJson("/api/v1/stories/{$story->id}")
        ->assertOk()
        ->assertJson([
            'data' => [
                'code' => 'STORY-0010',
                'is_locked' => false,
                'reading_status' => 'not_started',
                'has_pdf' => true,
            ],
        ]);

    expect(ReadingActivity::count())->toBe(0);
});

test('start-reading logs reading_activities for active child and rejects locked or cross-child requests', function () {
    $parentA = Account::create(['username' => 'sr_a', 'phone' => '+966501119002', 'password' => 'secret1234', 'role' => 'parent', 'status' => 'active']);
    $parentB = Account::create(['username' => 'sr_b', 'phone' => '+966501119003', 'password' => 'secret1234', 'role' => 'parent', 'status' => 'active']);
    $childA = Child::create(['account_id' => $parentA->id, 'name' => 'أحمد', 'date_of_birth' => '2018-01-01', 'gender' => 'male', 'status' => 'active']);
    $childB = Child::create(['account_id' => $parentB->id, 'name' => 'سارة', 'date_of_birth' => '2018-01-01', 'gender' => 'female', 'status' => 'active']);

    $freeStory = Story::create([
        'code' => 'STORY-0011',
        'title' => 'مجانية',
        'thumbnail_key' => 't.jpg',
        'cover_photo_key' => 'c.jpg',
        'access_type' => 'free',
        'age_group' => '5-9',
        'level_name' => 'المستوى 1',
        'outcome_name' => 'المفردات',
        'indicator_name' => 'المعنى',
        'is_active' => true,
    ]);
    $paidStory = Story::create([
        'code' => 'STORY-0012',
        'title' => 'مدفوعة',
        'thumbnail_key' => 't.jpg',
        'cover_photo_key' => 'c.jpg',
        'pdf_key' => 'stories/0012/story.pdf',
        'access_type' => 'paid',
        'age_group' => '5-9',
        'level_name' => 'المستوى 1',
        'outcome_name' => 'الفهم',
        'indicator_name' => 'الفكرة',
        'is_active' => true,
    ]);

    $tokenA = $parentA->createToken('a')->plainTextToken;

    // Cross-child IDOR rejected (403)
    $this->withToken($tokenA)
        ->withHeader('X-Active-Child-Id', (string) $childB->id)
        ->postJson("/api/v1/stories/{$freeStory->id}/start-reading")
        ->assertStatus(403);

    // Locked paid story rejected (403)
    $this->withToken($tokenA)
        ->withHeader('X-Active-Child-Id', (string) $childA->id)
        ->postJson("/api/v1/stories/{$paidStory->id}/start-reading")
        ->assertStatus(403);

    // Authorized free story logs reading_activities
    $this->withToken($tokenA)
        ->withHeader('X-Active-Child-Id', (string) $childA->id)
        ->postJson("/api/v1/stories/{$freeStory->id}/start-reading")
        ->assertOk()
        ->assertJson(['data' => ['reading_status' => 'in_progress', 'child_id' => $childA->id]]);

    expect(ReadingActivity::where('child_id', $childA->id)->where('story_id', $freeStory->id)->count())->toBe(1);
});

test('pdf-download returns signed S3 attachment URL for authorized stories and 403 for locked stories', function () {
    Storage::fake('s3');
    Storage::disk('s3')->put('stories/0020/story.pdf', 'pdf-bytes');

    $parent = Account::create(['username' => 'pdf_p', 'phone' => '+966501119004', 'password' => 'secret1234', 'role' => 'parent', 'status' => 'active']);
    $child = Child::create(['account_id' => $parent->id, 'name' => 'أحمد', 'date_of_birth' => '2018-01-01', 'gender' => 'male', 'status' => 'active']);
    $paidStory = Story::create([
        'code' => 'STORY-0020',
        'title' => 'قصة PDF',
        'thumbnail_key' => 't.jpg',
        'cover_photo_key' => 'c.jpg',
        'pdf_key' => 'stories/0020/story.pdf',
        'access_type' => 'paid',
        'age_group' => '5-9',
        'level_name' => 'المستوى 1',
        'outcome_name' => 'الفهم',
        'indicator_name' => 'الفكرة',
        'is_active' => true,
    ]);

    $token = $parent->createToken('test')->plainTextToken;

    // Locked without subscription -> 403
    $this->withToken($token)
        ->withHeader('X-Active-Child-Id', (string) $child->id)
        ->getJson("/api/v1/stories/{$paidStory->id}/pdf-download")
        ->assertStatus(403);

    // Subscribe parent to 5-9 package
    $package = Package::create(['name' => '5-9', 'audience' => 'individual', 'duration_type' => 'months', 'duration_value' => 1, 'age_groups' => ['5-9'], 'price' => 49, 'currency' => 'SAR', 'is_active' => true]);
    Subscription::create(['account_id' => $parent->id, 'package_id' => $package->id, 'status' => 'active', 'starts_at' => now(), 'ends_at' => now()->addDays(10)]);

    $this->withToken($token)
        ->withHeader('X-Active-Child-Id', (string) $child->id)
        ->getJson("/api/v1/stories/{$paidStory->id}/pdf-download")
        ->assertOk()
        ->assertJson([
            'data' => [
                'filename' => 'STORY-0020.pdf',
                'disposition' => 'attachment',
            ],
        ])
        ->assertJsonStructure(['data' => ['download_url']]);
});
