<?php

use App\Models\Account;
use App\Models\Child;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\Story;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function seedStoryWithQuiz(string $accessType = 'free'): array
{
    $story = Story::create([
        'code' => 'STORY-'.random_int(1000, 9999),
        'title' => 'قصة الاختبار',
        'thumbnail_key' => 't.jpg',
        'cover_photo_key' => 'c.jpg',
        'access_type' => $accessType,
        'age_group' => '5-9',
        'level_name' => 'المستوى 1',
        'outcome_name' => 'الفهم',
        'indicator_name' => 'الفكرة',
        'is_active' => true,
    ]);

    $quiz = Quiz::create(['story_id' => $story->id, 'is_active' => true, 'max_score' => 2]);
    $q1 = QuizQuestion::create([
        'quiz_id' => $quiz->id,
        'question_type' => 'mcq',
        'question_text' => 'سؤال اختيار من متعدد؟',
        'options' => ['أ', 'ب', 'ج', 'د'],
        'correct_answer' => 'أ',
        'sort_order' => 1,
    ]);
    $q2 = QuizQuestion::create([
        'quiz_id' => $quiz->id,
        'question_type' => 'tf',
        'question_text' => 'سؤال صح أم خطأ؟',
        'options' => ['صح', 'خطأ'],
        'correct_answer' => 'صح',
        'sort_order' => 2,
    ]);

    return [$story, $quiz, $q1, $q2];
}

test('fetches MCQ and T&F quiz without leaking correct_answer and rejects locked stories', function () {
    [$freeStory] = seedStoryWithQuiz('free');
    [$paidStory] = seedStoryWithQuiz('paid');

    $parent = Account::create(['username' => 'q_p', 'phone' => '+966501118001', 'password' => 'secret1234', 'role' => 'parent', 'status' => 'active']);
    $child = Child::create(['account_id' => $parent->id, 'name' => 'أحمد', 'date_of_birth' => '2018-01-01', 'gender' => 'male', 'status' => 'active']);
    $token = $parent->createToken('test')->plainTextToken;

    $res = $this->withToken($token)
        ->withHeader('X-Active-Child-Id', (string) $child->id)
        ->getJson("/api/v1/stories/{$freeStory->id}/quiz");

    $res->assertOk()->assertJsonCount(2, 'data.questions');
    expect(array_key_exists('correct_answer', $res->json('data.questions.0')))->toBeFalse();

    // Locked paid story -> 403
    $this->withToken($token)
        ->withHeader('X-Active-Child-Id', (string) $child->id)
        ->getJson("/api/v1/stories/{$paidStory->id}/quiz")
        ->assertStatus(403);
});

test('grades server-side, increments attempts, and never overwrites higher score with lower score', function () {
    [$story, , $q1, $q2] = seedStoryWithQuiz('free');

    $parent = Account::create(['username' => 'q_grade', 'phone' => '+966501118002', 'password' => 'secret1234', 'role' => 'parent', 'status' => 'active']);
    $child = Child::create(['account_id' => $parent->id, 'name' => 'أحمد', 'date_of_birth' => '2018-01-01', 'gender' => 'male', 'status' => 'active']);
    $token = $parent->createToken('test')->plainTextToken;

    // Attempt 1: 2/2 (100%)
    $start1 = $this->withToken($token)
        ->withHeader('X-Active-Child-Id', (string) $child->id)
        ->postJson("/api/v1/stories/{$story->id}/quiz/start")
        ->assertCreated();

    $this->withToken($token)
        ->withHeader('X-Active-Child-Id', (string) $child->id)
        ->postJson("/api/v1/stories/{$story->id}/quiz/submit", [
            'attempt_id' => $start1->json('data.attempt_id'),
            'answers' => [
                (string) $q1->id => 'أ',
                (string) $q2->id => 'صح',
            ],
        ])
        ->assertOk()
        ->assertJson([
            'data' => [
                'score' => 2,
                'max_score' => 2,
                'percentage' => 100,
                'attempts_count' => 1,
                'highest_score' => 2,
            ],
        ]);

    // Attempt 2: 1/2 (50%) -> highest_score must remain 2!
    $this->withToken($token)
        ->withHeader('X-Active-Child-Id', (string) $child->id)
        ->postJson("/api/v1/stories/{$story->id}/quiz/submit", [
            'answers' => [
                (string) $q1->id => 'ب',
                (string) $q2->id => 'صح',
            ],
        ])
        ->assertOk()
        ->assertJson([
            'data' => [
                'score' => 1,
                'attempts_count' => 2,
                'previous_highest_score' => 2,
                'highest_score' => 2,
            ],
        ]);
});

test('isolates attempt history (/api/v1/attempts) per active child', function () {
    [$story, , $q1, $q2] = seedStoryWithQuiz('free');

    $parent = Account::create(['username' => 'q_iso', 'phone' => '+966501118003', 'password' => 'secret1234', 'role' => 'parent', 'status' => 'active']);
    $child1 = Child::create(['account_id' => $parent->id, 'name' => 'أحمد', 'date_of_birth' => '2018-01-01', 'gender' => 'male', 'status' => 'active']);
    $child2 = Child::create(['account_id' => $parent->id, 'name' => 'سارة', 'date_of_birth' => '2016-01-01', 'gender' => 'female', 'status' => 'active']);
    $token = $parent->createToken('test')->plainTextToken;

    $this->withToken($token)
        ->withHeader('X-Active-Child-Id', (string) $child1->id)
        ->postJson("/api/v1/stories/{$story->id}/quiz/submit", [
            'answers' => [(string) $q1->id => 'أ', (string) $q2->id => 'صح'],
        ])->assertOk();

    // Child 1 sees 1 entry
    $this->withToken($token)
        ->withHeader('X-Active-Child-Id', (string) $child1->id)
        ->getJson('/api/v1/attempts')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    // Child 2 sees 0 entries
    $this->withToken($token)
        ->withHeader('X-Active-Child-Id', (string) $child2->id)
        ->getJson('/api/v1/attempts')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});
