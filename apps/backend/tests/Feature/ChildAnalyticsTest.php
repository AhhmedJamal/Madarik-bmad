<?php

use App\Models\Account;
use App\Models\Badge;
use App\Models\Child;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\ReadingActivity;
use App\Models\Story;
use App\Models\UserBadge;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('P-23 returns 4 KPIs and records scoped strictly to active child and rejects unauthorized access', function () {
    $parentA = Account::create([
        'username' => 'p_ana_a',
        'phone' => '+966501118001',
        'password' => 'secret1234',
        'role' => 'parent',
        'status' => 'active',
    ]);
    $parentB = Account::create([
        'username' => 'p_ana_b',
        'phone' => '+966501118002',
        'password' => 'secret1234',
        'role' => 'parent',
        'status' => 'active',
    ]);
    $student = Account::create([
        'username' => 's_ana',
        'phone' => '+966501118003',
        'password' => 'secret1234',
        'role' => 'school_student',
        'status' => 'active',
    ]);

    $child1 = Child::create([
        'account_id' => $parentA->id,
        'name' => 'ليلى',
        'date_of_birth' => '2017-03-10',
        'gender' => 'female',
        'status' => 'active',
    ]);
    $child2 = Child::create([
        'account_id' => $parentA->id,
        'name' => 'عمر',
        'date_of_birth' => '2016-04-10',
        'gender' => 'male',
        'status' => 'active',
    ]);
    $otherParentChild = Child::create([
        'account_id' => $parentB->id,
        'name' => 'طفل آخر',
        'date_of_birth' => '2016-06-01',
        'gender' => 'male',
        'status' => 'active',
    ]);

    $story1 = Story::create([
        'code' => 'STORY-6001',
        'title' => 'قصة المستوى الأول',
        'thumbnail_key' => 't1.jpg',
        'cover_photo_key' => 'c1.jpg',
        'access_type' => 'free',
        'age_group' => '5-9',
        'level_name' => 'المستوى 1',
        'outcome_name' => 'الفهم',
        'indicator_name' => 'الأفكار',
        'is_active' => true,
    ]);
    $story2 = Story::create([
        'code' => 'STORY-6002',
        'title' => 'قصة المستوى الثاني',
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
    $quiz2 = Quiz::create(['story_id' => $story2->id, 'is_active' => true, 'max_score' => 2]);

    // Child 1: 2 stories read, 2 quizzes completed (80% & 100% => avg 90%), 1 badge
    ReadingActivity::create([
        'account_id' => $parentA->id,
        'child_id' => $child1->id,
        'story_id' => $story1->id,
        'status' => 'completed',
        'started_at' => now()->subDays(2),
        'completed_at' => now()->subDays(2),
    ]);
    ReadingActivity::create([
        'account_id' => $parentA->id,
        'child_id' => $child1->id,
        'story_id' => $story2->id,
        'status' => 'completed',
        'started_at' => now()->subDay(),
        'completed_at' => now()->subDay(),
    ]);
    QuizAttempt::create([
        'account_id' => $parentA->id,
        'child_id' => $child1->id,
        'quiz_id' => $quiz1->id,
        'story_id' => $story1->id,
        'attempt_number' => 1,
        'score' => 1,
        'max_score' => 2,
        'percentage' => 80,
        'status' => 'completed',
        'started_at' => now()->subDays(2),
        'completed_at' => now()->subDays(2),
    ]);
    QuizAttempt::create([
        'account_id' => $parentA->id,
        'child_id' => $child1->id,
        'quiz_id' => $quiz2->id,
        'story_id' => $story2->id,
        'attempt_number' => 1,
        'score' => 2,
        'max_score' => 2,
        'percentage' => 100,
        'status' => 'completed',
        'started_at' => now()->subDay(),
        'completed_at' => now()->subDay(),
    ]);
    $badge = Badge::create([
        'name' => 'وسام التحليل',
        'description' => 'وصف',
        'icon_key' => 'medal-1',
        'required_quizzes_count' => 1,
        'is_active' => true,
    ]);
    UserBadge::create([
        'account_id' => $parentA->id,
        'child_id' => $child1->id,
        'badge_id' => $badge->id,
        'awarded_at' => now(),
    ]);

    // Additional completed + in_progress attempts on story1 to verify highest_score_percentage & attempts_count
    QuizAttempt::create([
        'account_id' => $parentA->id,
        'child_id' => $child1->id,
        'quiz_id' => $quiz1->id,
        'story_id' => $story1->id,
        'attempt_number' => 2,
        'score' => 1,
        'max_score' => 2,
        'percentage' => 50,
        'status' => 'completed',
        'started_at' => now()->subDays(2),
        'completed_at' => now()->subDays(2),
    ]);
    QuizAttempt::create([
        'account_id' => $parentA->id,
        'child_id' => $child1->id,
        'quiz_id' => $quiz1->id,
        'story_id' => $story1->id,
        'attempt_number' => 3,
        'score' => 0,
        'max_score' => 2,
        'percentage' => 0,
        'status' => 'started',
        'started_at' => now()->subDays(2),
    ]);

    // Sibling child2 activity & quiz attempt must NOT bleed into child1 KPIs or records
    ReadingActivity::create([
        'account_id' => $parentA->id,
        'child_id' => $child2->id,
        'story_id' => $story1->id,
        'status' => 'in_progress',
        'started_at' => now(),
    ]);
    QuizAttempt::create([
        'account_id' => $parentA->id,
        'child_id' => $child2->id,
        'quiz_id' => $quiz1->id,
        'story_id' => $story1->id,
        'attempt_number' => 1,
        'score' => 2,
        'max_score' => 2,
        'percentage' => 100,
        'status' => 'completed',
        'started_at' => now(),
        'completed_at' => now(),
    ]);

    $parentToken = $parentA->createToken('p')->plainTextToken;

    // Missing X-Active-Child-Id -> 403
    $this->withToken($parentToken)->getJson('/api/v1/results/child')->assertStatus(403);

    // Cross-parent child -> 403
    $this->withToken($parentToken)
        ->withHeader('X-Active-Child-Id', (string) $otherParentChild->id)
        ->getJson('/api/v1/results/child')
        ->assertStatus(403);

    // Valid active child -> exact 4 KPIs (avg of 80, 100, 50 = 76.67) & 2 records
    $this->withToken($parentToken)
        ->withHeader('X-Active-Child-Id', (string) $child1->id)
        ->getJson('/api/v1/results/child')
        ->assertOk()
        ->assertJsonPath('data.kpis.stories_read', 2)
        ->assertJsonPath('data.kpis.quizzes_completed', 2)
        ->assertJsonPath('data.kpis.average_score', 76.67)
        ->assertJsonPath('data.kpis.earned_badges', 1)
        ->assertJsonCount(2, 'data.records');

    // Filtered by level + verify per-record attempts_count, highest_score_percentage, reading_status
    $this->withToken($parentToken)
        ->withHeader('X-Active-Child-Id', (string) $child1->id)
        ->getJson('/api/v1/results/child?level=' . urlencode('المستوى 1'))
        ->assertOk()
        ->assertJsonCount(1, 'data.records')
        ->assertJsonPath('data.records.0.story_id', $story1->id)
        ->assertJsonPath('data.records.0.attempts_count', 2)
        ->assertJsonPath('data.records.0.highest_score_percentage', 80)
        ->assertJsonPath('data.records.0.reading_status', 'completed');

    $this->app['auth']->forgetGuards();

    // Non-parent role -> 403
    $studentToken = $student->createToken('s')->plainTextToken;
    $this->withToken($studentToken)->getJson('/api/v1/results/child')->assertStatus(403);
});

test('P-24 orders parent children by latest activity descending and isolates across parents', function () {
    $parentA = Account::create([
        'username' => 'p_all_a',
        'phone' => '+966501118011',
        'password' => 'secret1234',
        'role' => 'parent',
        'status' => 'active',
    ]);
    $parentB = Account::create([
        'username' => 'p_all_b',
        'phone' => '+966501118012',
        'password' => 'secret1234',
        'role' => 'parent',
        'status' => 'active',
    ]);

    $olderChild = Child::create([
        'account_id' => $parentA->id,
        'name' => 'الطفل الأقدم',
        'date_of_birth' => '2016-01-01',
        'gender' => 'male',
        'status' => 'active',
        'last_activity_at' => now()->subDays(5),
    ]);
    $newestChild = Child::create([
        'account_id' => $parentA->id,
        'name' => 'الطفل الأحدث',
        'date_of_birth' => '2017-01-01',
        'gender' => 'female',
        'status' => 'active',
        'last_activity_at' => now()->subHour(),
    ]);
    $noActivityChild = Child::create([
        'account_id' => $parentA->id,
        'name' => 'بدون نشاط',
        'date_of_birth' => '2018-01-01',
        'gender' => 'male',
        'status' => 'active',
        'last_activity_at' => null,
    ]);
    Child::create([
        'account_id' => $parentB->id,
        'name' => 'طفل حساب آخر',
        'date_of_birth' => '2017-05-05',
        'gender' => 'female',
        'status' => 'active',
        'last_activity_at' => now(),
    ]);

    $story = Story::create([
        'code' => 'STORY-6010',
        'title' => 'قصة الملخص',
        'thumbnail_key' => 't.jpg',
        'cover_photo_key' => 'c.jpg',
        'access_type' => 'free',
        'age_group' => '5-9',
        'level_name' => 'المستوى 1',
        'outcome_name' => 'الفهم',
        'indicator_name' => 'الفكرة',
        'is_active' => true,
    ]);
    $quiz = Quiz::create(['story_id' => $story->id, 'is_active' => true, 'max_score' => 2]);
    ReadingActivity::create([
        'account_id' => $parentA->id,
        'child_id' => $newestChild->id,
        'story_id' => $story->id,
        'status' => 'completed',
        'started_at' => now()->subMinutes(10),
        'completed_at' => now()->subMinutes(10),
    ]);
    QuizAttempt::create([
        'account_id' => $parentA->id,
        'child_id' => $newestChild->id,
        'quiz_id' => $quiz->id,
        'story_id' => $story->id,
        'attempt_number' => 1,
        'score' => 2,
        'max_score' => 2,
        'percentage' => 100,
        'status' => 'completed',
        'started_at' => now()->subMinutes(5),
        'completed_at' => now()->subMinutes(5),
    ]);

    $token = $parentA->createToken('p')->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/v1/results/children')
        ->assertOk()
        ->assertJsonCount(3, 'data.children')
        ->assertJsonPath('data.children.0.id', $newestChild->id)
        ->assertJsonPath('data.children.0.stories_read', 1)
        ->assertJsonPath('data.children.0.quizzes_completed', 1)
        ->assertJsonPath('data.children.0.average_score', 100)
        ->assertJsonPath('data.children.1.id', $olderChild->id)
        ->assertJsonPath('data.children.2.id', $noActivityChild->id);

    $this->app['auth']->forgetGuards();

    $student = Account::create([
        'username' => 's_all_forb',
        'phone' => '+966501118013',
        'password' => 'secret1234',
        'role' => 'school_student',
        'status' => 'active',
    ]);
    $this->withToken($student->createToken('s')->plainTextToken)
        ->getJson('/api/v1/results/children')
        ->assertStatus(403);
});
