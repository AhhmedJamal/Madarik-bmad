<?php

use App\Models\Story;
use App\Models\StoryBlock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('unauthenticated visitor can list stories, read free story blocks, and download free story PDF attachment', function () {
    Storage::fake('s3');
    Storage::disk('s3')->buildTemporaryUrlsUsing(function ($path, $expiration, $options) {
        $disposition = $options['ResponseContentDisposition'] ?? '';

        return "https://s3.example.test/{$path}?disposition=" . urlencode($disposition);
    });

    $freeStory = Story::create([
        'code' => 'FREE-8001',
        'title' => 'قصة مجانية للزائر',
        'thumbnail_key' => 't1.jpg',
        'cover_photo_key' => 'c1.jpg',
        'pdf_key' => 'pdfs/free-8001.pdf',
        'access_type' => 'free',
        'age_group' => '5-9',
        'level_name' => 'المستوى 1',
        'outcome_name' => 'الفهم',
        'indicator_name' => 'الفكرة',
        'is_active' => true,
    ]);
    StoryBlock::create([
        'story_id' => $freeStory->id,
        'block_type' => 'text',
        'content' => 'فقرة مجانية للزائر',
        'sort_order' => 1,
    ]);

    $paidStory = Story::create([
        'code' => 'PAID-8002',
        'title' => 'قصة مدفوعة',
        'thumbnail_key' => 't2.jpg',
        'cover_photo_key' => 'c2.jpg',
        'pdf_key' => 'pdfs/paid-8002.pdf',
        'access_type' => 'paid',
        'age_group' => '5-9',
        'level_name' => 'المستوى 2',
        'outcome_name' => 'التحليل',
        'indicator_name' => 'الأحداث',
        'is_active' => true,
    ]);

    // Visitor lists stories without token or X-Active-Child-Id
    $this->getJson('/api/v1/stories')
        ->assertOk()
        ->assertJsonCount(2, 'data.stories')
        ->assertJsonPath('data.stories.0.is_locked', false)
        ->assertJsonPath('data.stories.1.is_locked', true);

    // Visitor reads free story details & blocks
    $this->getJson("/api/v1/stories/{$freeStory->id}")
        ->assertOk()
        ->assertJsonPath('data.is_locked', false)
        ->assertJsonCount(1, 'data.blocks')
        ->assertJsonPath('data.blocks.0.content', 'فقرة مجانية للزائر');

    // Visitor downloads free story PDF attachment
    $pdfRes = $this->getJson("/api/v1/stories/{$freeStory->id}/pdf-download")
        ->assertOk()
        ->assertJsonPath('data.disposition', 'attachment');

    expect($pdfRes->json('data.download_url'))->toContain('attachment');
});

test('unauthenticated visitor is blocked from paid stories, paid PDFs, start-reading, and quiz submission', function () {
    $freeStory = Story::create([
        'code' => 'FREE-8003',
        'title' => 'قصة مجانية',
        'thumbnail_key' => 't3.jpg',
        'cover_photo_key' => 'c3.jpg',
        'pdf_key' => 'pdfs/free-8003.pdf',
        'access_type' => 'free',
        'age_group' => '5-9',
        'level_name' => 'المستوى 1',
        'outcome_name' => 'الفهم',
        'indicator_name' => 'الفكرة',
        'is_active' => true,
    ]);

    $paidStory = Story::create([
        'code' => 'PAID-8004',
        'title' => 'قصة مدفوعة مقفلة',
        'thumbnail_key' => 't4.jpg',
        'cover_photo_key' => 'c4.jpg',
        'pdf_key' => 'pdfs/paid-8004.pdf',
        'access_type' => 'paid',
        'age_group' => '10-12',
        'level_name' => 'المستوى 2',
        'outcome_name' => 'التحليل',
        'indicator_name' => 'الأحداث',
        'is_active' => true,
    ]);

    $this->getJson("/api/v1/stories/{$paidStory->id}")->assertStatus(403);
    $this->getJson("/api/v1/stories/{$paidStory->id}/pdf-download")->assertStatus(403);
    $this->postJson("/api/v1/stories/{$freeStory->id}/start-reading")->assertStatus(401);
    $this->postJson("/api/v1/stories/{$freeStory->id}/quiz/submit", ['answers' => []])->assertStatus(401);
});
