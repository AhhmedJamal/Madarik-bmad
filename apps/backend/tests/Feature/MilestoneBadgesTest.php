<?php

use App\Models\Account;
use App\Models\Badge;
use App\Models\Child;
use App\Models\Notification;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\Story;
use App\Models\UserBadge;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('awards milestone badge automatically on quiz completion, increments badges_count, and never duplicates', function () {
    $badge1 = Badge::create([
        'name' => 'القارئ المبتدئ',
        'description' => 'إتمام اختبار واحد',
        'icon_key' => 'medal-bronze',
        'required_quizzes_count' => 1,
        'is_active' => true,
    ]);

    $parent = Account::create(['username' => 'b_p', 'phone' => '+966501117001', 'password' => 'secret1234', 'role' => 'parent', 'status' => 'active']);
    $child = Child::create(['account_id' => $parent->id, 'name' => 'أحمد', 'date_of_birth' => '2018-01-01', 'gender' => 'male', 'status' => 'active']);

    $story = Story::create([
        'code' => 'STORY-5001',
        'title' => 'قصة الوسام',
        'thumbnail_key' => 't.jpg',
        'cover_photo_key' => 'c.jpg',
        'access_type' => 'free',
        'age_group' => '5-9',
        'level_name' => 'المستوى 1',
        'outcome_name' => 'الفهم',
        'indicator_name' => 'الفكرة',
        'is_active' => true,
    ]);
    $quiz = Quiz::create(['story_id' => $story->id, 'is_active' => true, 'max_score' => 1]);
    $q = QuizQuestion::create([
        'quiz_id' => $quiz->id,
        'question_type' => 'tf',
        'question_text' => 'سؤال؟',
        'options' => ['صح', 'خطأ'],
        'correct_answer' => 'صح',
        'sort_order' => 1,
    ]);

    $token = $parent->createToken('test')->plainTextToken;

    // First submit awards badge
    $res1 = $this->withToken($token)
        ->withHeader('X-Active-Child-Id', (string) $child->id)
        ->postJson("/api/v1/stories/{$story->id}/quiz/submit", [
            'answers' => [(string) $q->id => 'صح'],
        ])
        ->assertOk()
        ->assertJson([
            'data' => [
                'badges_count' => 1,
                'newly_awarded_badges' => [
                    ['id' => $badge1->id, 'name' => 'القارئ المبتدئ'],
                ],
            ],
        ]);

    expect($child->fresh()->badges_count)->toBe(1);
    expect(UserBadge::where('child_id', $child->id)->count())->toBe(1);
    expect(Notification::where('account_id', $parent->id)->where('type', 'badge_awarded')->count())->toBe(1);

    // Second submit on same quiz must NOT duplicate badge or notification
    $this->withToken($token)
        ->withHeader('X-Active-Child-Id', (string) $child->id)
        ->postJson("/api/v1/stories/{$story->id}/quiz/submit", [
            'answers' => [(string) $q->id => 'صح'],
        ])
        ->assertOk()
        ->assertJson([
            'data' => [
                'badges_count' => 1,
                'newly_awarded_badges' => [],
            ],
        ]);

    expect(UserBadge::where('child_id', $child->id)->count())->toBe(1);
});

test('retroactive badge award processes existing attempts without duplicates and enforces Admin RBAC', function () {
    $parent = Account::create(['username' => 'retro_p', 'phone' => '+966501117002', 'password' => 'secret1234', 'role' => 'parent', 'status' => 'active']);
    $admin = Account::create(['username' => 'retro_admin', 'phone' => '+966501117003', 'password' => 'secret1234', 'role' => 'admin', 'status' => 'active']);
    $child = Child::create(['account_id' => $parent->id, 'name' => 'سارة', 'date_of_birth' => '2016-01-01', 'gender' => 'female', 'status' => 'active']);

    $story = Story::create([
        'code' => 'STORY-5002',
        'title' => 'قصة سابقة',
        'thumbnail_key' => 't.jpg',
        'cover_photo_key' => 'c.jpg',
        'access_type' => 'free',
        'age_group' => '10-12',
        'level_name' => 'المستوى 2',
        'outcome_name' => 'التحليل',
        'indicator_name' => 'الأحداث',
        'is_active' => true,
    ]);
    $quiz = Quiz::create(['story_id' => $story->id, 'is_active' => true, 'max_score' => 1]);
    QuizAttempt::create([
        'account_id' => $parent->id,
        'child_id' => $child->id,
        'quiz_id' => $quiz->id,
        'story_id' => $story->id,
        'attempt_number' => 1,
        'score' => 1,
        'max_score' => 1,
        'percentage' => 100,
        'status' => 'completed',
        'started_at' => now()->subDay(),
        'completed_at' => now()->subDay(),
    ]);

    // Badge added retroactively after attempt was completed
    Badge::create([
        'name' => 'وسام رجعي',
        'description' => 'وسام بأثر رجعي',
        'icon_key' => 'medal-gold',
        'required_quizzes_count' => 1,
        'is_active' => true,
    ]);

    $parentToken = $parent->createToken('p')->plainTextToken;
    $adminToken = $admin->createToken('a')->plainTextToken;

    // Non-admin rejected (403)
    $this->withToken($parentToken)->postJson('/api/v1/admin/badges/award-retroactive')->assertStatus(403);

    $this->app['auth']->forgetGuards();

    // Admin triggers retroactive award -> awards 1 badge
    $this->withToken($adminToken)->postJson('/api/v1/admin/badges/award-retroactive')
        ->assertOk()
        ->assertJson(['data' => ['awarded_count' => 1]]);

    // Second run awards 0 (no duplicates)
    $this->withToken($adminToken)->postJson('/api/v1/admin/badges/award-retroactive')
        ->assertOk()
        ->assertJson(['data' => ['awarded_count' => 0]]);

    expect($child->fresh()->badges_count)->toBe(1);
});

it('lists earned badges and active milestones with strict per-child isolation on GET /api/v1/badges', function () {
    $parent = Account::create(['username' => 'b_p_iso', 'phone' => '+966501117010', 'password' => 'secret1234', 'role' => 'parent', 'status' => 'active']);
    $childA = Child::create([
        'account_id' => $parent->id,
        'name' => 'أحمد',
        'date_of_birth' => '2016-05-01',
        'gender' => 'male',
        'is_active' => true,
        'badges_count' => 1,
    ]);
    $childB = Child::create([
        'account_id' => $parent->id,
        'name' => 'سارة',
        'date_of_birth' => '2017-05-01',
        'gender' => 'female',
        'is_active' => true,
        'badges_count' => 0,
    ]);

    $activeBadge = Badge::create([
        'name' => 'وسام البداية',
        'description' => 'أول اختبار',
        'icon_key' => 'medal-bronze',
        'required_quizzes_count' => 1,
        'is_active' => true,
    ]);
    Badge::create([
        'name' => 'وسام غير نشط',
        'description' => 'مخفي',
        'icon_key' => 'medal-hidden',
        'required_quizzes_count' => 1,
        'is_active' => false,
    ]);

    UserBadge::create([
        'account_id' => $parent->id,
        'child_id' => $childA->id,
        'badge_id' => $activeBadge->id,
        'awarded_at' => now(),
    ]);

    $token = $parent->createToken('p')->plainTextToken;

    $this->withToken($token)
        ->withHeader('X-Active-Child-Id', (string) $childA->id)
        ->getJson('/api/v1/badges')
        ->assertOk()
        ->assertJsonPath('data.badges_count', 1)
        ->assertJsonCount(1, 'data.earned_badges')
        ->assertJsonCount(1, 'data.milestones')
        ->assertJsonPath('data.milestones.0.earned', true);

    $this->withToken($token)
        ->withHeader('X-Active-Child-Id', (string) $childB->id)
        ->getJson('/api/v1/badges')
        ->assertOk()
        ->assertJsonPath('data.badges_count', 0)
        ->assertJsonCount(0, 'data.earned_badges')
        ->assertJsonPath('data.milestones.0.earned', false);
});

it('awards badges for school_student accounts without child_id and withholds unearned or inactive badges', function () {
    $student = Account::create(['username' => 'b_stu', 'phone' => '+966501117011', 'password' => 'secret1234', 'role' => 'school_student', 'status' => 'active']);
    $story = Story::create([
        'code' => 'STORY-5011',
        'title' => 'قصة طالب المدرسة',
        'thumbnail_key' => 't.jpg',
        'cover_photo_key' => 'c.jpg',
        'access_type' => 'free',
        'age_group' => '10-12',
        'level_name' => 'المستوى 2',
        'outcome_name' => 'الفهم',
        'indicator_name' => 'الاستنتاج',
        'is_active' => true,
    ]);
    $quiz = Quiz::create(['story_id' => $story->id, 'is_active' => true, 'max_score' => 1]);
    $q = QuizQuestion::create([
        'quiz_id' => $quiz->id,
        'question_type' => 'tf',
        'question_text' => 'سؤال؟',
        'options' => ['صح', 'خطأ'],
        'correct_answer' => 'صح',
        'order_index' => 1,
    ]);

    Badge::create([
        'name' => 'وسام أول اختبار',
        'description' => '1 اختبار',
        'icon_key' => 'medal-1',
        'required_quizzes_count' => 1,
        'is_active' => true,
    ]);
    Badge::create([
        'name' => 'وسام 3 اختبارات',
        'description' => '3 اختبارات',
        'icon_key' => 'medal-3',
        'required_quizzes_count' => 3,
        'is_active' => true,
    ]);
    Badge::create([
        'name' => 'وسام معطل',
        'description' => 'معطل',
        'icon_key' => 'medal-off',
        'required_quizzes_count' => 1,
        'is_active' => false,
    ]);

    $token = $student->createToken('s')->plainTextToken;

    $this->withToken($token)
        ->postJson("/api/v1/stories/{$story->id}/quiz/submit", [
            'answers' => [(string) $q->id => 'صح'],
        ])
        ->assertOk()
        ->assertJsonCount(1, 'data.newly_awarded_badges')
        ->assertJsonPath('data.badges_count', 1);

    expect($student->fresh()->badges_count)->toBe(1);
    expect(UserBadge::query()->where('account_id', $student->id)->whereNull('child_id')->count())->toBe(1);
});

it('executes AwardEligibleBadgesJob safely for valid and missing actors', function () {
    $parent = Account::create(['username' => 'b_p_job', 'phone' => '+966501117012', 'password' => 'secret1234', 'role' => 'parent', 'status' => 'active']);
    $child = Child::create([
        'account_id' => $parent->id,
        'name' => 'نور',
        'date_of_birth' => '2016-01-01',
        'gender' => 'female',
        'is_active' => true,
    ]);
    $story = Story::create([
        'code' => 'STORY-5012',
        'title' => 'قصة الوظيفة',
        'thumbnail_key' => 't.jpg',
        'cover_photo_key' => 'c.jpg',
        'access_type' => 'free',
        'age_group' => '5-9',
        'level_name' => 'المستوى 1',
        'outcome_name' => 'الفهم',
        'indicator_name' => 'الفكرة',
        'is_active' => true,
    ]);
    $quiz = Quiz::create(['story_id' => $story->id, 'is_active' => true, 'max_score' => 1]);
    QuizAttempt::create([
        'account_id' => $parent->id,
        'child_id' => $child->id,
        'quiz_id' => $quiz->id,
        'story_id' => $story->id,
        'attempt_number' => 1,
        'score' => 1,
        'max_score' => 1,
        'percentage' => 100,
        'status' => 'completed',
        'started_at' => now(),
        'completed_at' => now(),
    ]);
    Badge::create([
        'name' => 'وسام الوظيفة',
        'description' => 'وسام',
        'icon_key' => 'medal-job',
        'required_quizzes_count' => 1,
        'is_active' => true,
    ]);

    \App\Jobs\AwardEligibleBadgesJob::dispatchSync($parent->id, $child->id);
    expect($child->fresh()->badges_count)->toBe(1);

    // Missing account & deleted child no-op safely
    \App\Jobs\AwardEligibleBadgesJob::dispatchSync(999999, null);
    \App\Jobs\AwardEligibleBadgesJob::dispatchSync($parent->id, 999999);
    expect($parent->fresh()->badges_count)->toBe(0);
});
