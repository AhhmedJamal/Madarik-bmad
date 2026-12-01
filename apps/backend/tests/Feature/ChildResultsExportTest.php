<?php

use App\Models\Account;
use App\Models\Child;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\ReadingActivity;
use App\Models\Story;
use Illuminate\Foundation\Testing\RefreshDatabase;
use OpenSpout\Reader\XLSX\Reader;

uses(RefreshDatabase::class);

test('streams a valid xlsx attachment scoped strictly to active child and optional filters', function () {
    $parent = Account::create([
        'username' => 'p_exp',
        'phone' => '+966501119001',
        'password' => 'secret1234',
        'role' => 'parent',
        'status' => 'active',
    ]);
    $child1 = Child::create([
        'account_id' => $parent->id,
        'name' => 'ليلى',
        'date_of_birth' => '2017-01-01',
        'gender' => 'female',
        'status' => 'active',
    ]);
    $child2 = Child::create([
        'account_id' => $parent->id,
        'name' => 'عمر',
        'date_of_birth' => '2016-01-01',
        'gender' => 'male',
        'status' => 'active',
    ]);

    $story1 = Story::create([
        'code' => 'STORY-6201',
        'title' => 'قصة الطفل الأول',
        'thumbnail_key' => 't1.jpg',
        'cover_photo_key' => 'c1.jpg',
        'access_type' => 'free',
        'age_group' => '5-9',
        'level_name' => 'المستوى 1',
        'outcome_name' => 'الفهم',
        'indicator_name' => 'الفكرة',
        'is_active' => true,
    ]);
    $story2 = Story::create([
        'code' => 'STORY-6202',
        'title' => 'قصة الطفل الثاني',
        'thumbnail_key' => 't2.jpg',
        'cover_photo_key' => 'c2.jpg',
        'access_type' => 'free',
        'age_group' => '5-9',
        'level_name' => 'المستوى 2',
        'outcome_name' => 'التحليل',
        'indicator_name' => 'الأحداث',
        'is_active' => true,
    ]);

    $quiz1 = Quiz::create(['story_id' => $story1->id, 'is_active' => true, 'max_score' => 2]);
    ReadingActivity::create([
        'account_id' => $parent->id,
        'child_id' => $child1->id,
        'story_id' => $story1->id,
        'status' => 'completed',
        'started_at' => now()->subHour(),
        'completed_at' => now()->subMinutes(30),
    ]);
    QuizAttempt::create([
        'account_id' => $parent->id,
        'child_id' => $child1->id,
        'quiz_id' => $quiz1->id,
        'story_id' => $story1->id,
        'attempt_number' => 1,
        'score' => 2,
        'max_score' => 2,
        'percentage' => 100,
        'status' => 'completed',
        'started_at' => now()->subMinutes(20),
        'completed_at' => now()->subMinutes(10),
    ]);

    // Second story activity for child1 (different level/outcome/indicator)
    ReadingActivity::create([
        'account_id' => $parent->id,
        'child_id' => $child1->id,
        'story_id' => $story2->id,
        'status' => 'in_progress',
        'started_at' => now()->subMinutes(5),
    ]);

    // Sibling activity must NOT appear in child1's export
    ReadingActivity::create([
        'account_id' => $parent->id,
        'child_id' => $child2->id,
        'story_id' => $story2->id,
        'status' => 'completed',
        'started_at' => now(),
        'completed_at' => now(),
    ]);

    $token = $parent->createToken('p')->plainTextToken;

    $response = $this->withToken($token)
        ->withHeader('X-Active-Child-Id', (string) $child1->id)
        ->get('/api/v1/results/child/export?level=' . urlencode('المستوى 1') . '&outcome=' . urlencode('الفهم') . '&indicator=' . urlencode('الفكرة'));

    $response->assertOk();
    expect($response->headers->get('Content-Type'))
        ->toContain('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    expect($response->headers->get('Content-Disposition'))
        ->toContain('attachment')
        ->toContain("child-results-{$child1->id}.xlsx");

    $bytes = $response->streamedContent();
    $tmp = tempnam(sys_get_temp_dir(), 'xlsx_test_') . '.xlsx';
    file_put_contents($tmp, $bytes);

    $rows = [];
    $reader = new Reader();
    $reader->open($tmp);
    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $rows[] = $row->toArray();
        }
    }
    $reader->close();
    @unlink($tmp);

    expect($rows)->toHaveCount(2);
    expect($rows[0][0])->toBe('عنوان القصة');
    expect($rows[1][0])->toBe('قصة الطفل الأول');
    expect($rows[1][6])->toBe(100);
});

test('rejects missing or cross-parent X-Active-Child-Id and unauthorized roles on export', function () {
    $parentA = Account::create([
        'username' => 'p_exp_a',
        'phone' => '+966501119011',
        'password' => 'secret1234',
        'role' => 'parent',
        'status' => 'active',
    ]);
    $parentB = Account::create([
        'username' => 'p_exp_b',
        'phone' => '+966501119012',
        'password' => 'secret1234',
        'role' => 'parent',
        'status' => 'active',
    ]);
    $student = Account::create([
        'username' => 's_exp',
        'phone' => '+966501119013',
        'password' => 'secret1234',
        'role' => 'school_student',
        'status' => 'active',
    ]);
    $childB = Child::create([
        'account_id' => $parentB->id,
        'name' => 'طفل ب',
        'date_of_birth' => '2017-01-01',
        'gender' => 'male',
        'status' => 'active',
    ]);

    $this->getJson('/api/v1/results/child/export')->assertStatus(401);

    $tokenA = $parentA->createToken('a')->plainTextToken;
    $this->withToken($tokenA)->getJson('/api/v1/results/child/export')->assertStatus(403);
    $this->withToken($tokenA)
        ->withHeader('X-Active-Child-Id', '999999')
        ->getJson('/api/v1/results/child/export')
        ->assertStatus(404);
    $this->withToken($tokenA)
        ->withHeader('X-Active-Child-Id', (string) $childB->id)
        ->getJson('/api/v1/results/child/export')
        ->assertStatus(403);

    $this->app['auth']->forgetGuards();

    $tokenS = $student->createToken('s')->plainTextToken;
    $this->withToken($tokenS)->getJson('/api/v1/results/child/export')->assertStatus(403);
});
