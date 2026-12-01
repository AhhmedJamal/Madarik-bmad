<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Child;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\ReadingActivity;
use App\Models\Story;
use App\Services\Reading\BadgeAwardService;
use App\Services\Reading\StoryAccessService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QuizController extends Controller
{
    public function __construct(
        private readonly StoryAccessService $storyAccess,
        private readonly BadgeAwardService $badgeAwardService,
    ) {
    }

    public function show(Request $request, Story $story): JsonResponse
    {
        if (! $story->is_active) {
            return ApiResponse::error('القصة غير متاحة.', 404);
        }

        $account = $request->user();
        /** @var Child|null $activeChild */
        $activeChild = $request->attributes->get('active_child');
        [$activeSub, $allowedAgeGroups] = $this->storyAccess->resolveAccessContext($account);

        if ($this->storyAccess->isStoryLocked($story, $account, $activeSub, $allowedAgeGroups)) {
            return ApiResponse::error('غير مصرح لك بالوصول لاختبار هذه القصة — يرجى الاشتراك.', 403);
        }

        $quiz = Quiz::query()->with('questions')->where('story_id', $story->id)->where('is_active', true)->first();
        if (! $quiz) {
            return ApiResponse::error('هذا الاختبار غير متاح حالياً.', 404);
        }

        $completedQuery = QuizAttempt::query()
            ->where('account_id', $account->id)
            ->where('child_id', $activeChild?->id)
            ->where('quiz_id', $quiz->id)
            ->where('status', 'completed');

        return ApiResponse::success([
            'quiz_id' => $quiz->id,
            'story_id' => $story->id,
            'story_title' => $story->title,
            'max_score' => $quiz->questions->count(),
            'attempts_count' => (clone $completedQuery)->count(),
            'highest_score' => (int) ((clone $completedQuery)->max('score') ?? 0),
            'questions' => $quiz->questions->map(fn ($q) => [
                'id' => $q->id,
                'question_type' => $q->question_type,
                'question_text' => $q->question_text,
                'options' => $q->options,
            ])->values(),
        ], 'تم جلب الاختبار بنجاح');
    }

    public function start(Request $request, Story $story): JsonResponse
    {
        if (! $story->is_active) {
            return ApiResponse::error('القصة غير متاحة.', 404);
        }

        $account = $request->user();
        /** @var Child|null $activeChild */
        $activeChild = $request->attributes->get('active_child');
        [$activeSub, $allowedAgeGroups] = $this->storyAccess->resolveAccessContext($account);

        if ($this->storyAccess->isStoryLocked($story, $account, $activeSub, $allowedAgeGroups)) {
            return ApiResponse::error('غير مصرح لك ببدء اختبار هذه القصة — يرجى الاشتراك.', 403);
        }

        $quiz = Quiz::query()->with('questions')->where('story_id', $story->id)->where('is_active', true)->first();
        if (! $quiz) {
            return ApiResponse::error('هذا الاختبار غير متاح حالياً.', 404);
        }

        $previousCount = QuizAttempt::query()
            ->where('account_id', $account->id)
            ->where('child_id', $activeChild?->id)
            ->where('quiz_id', $quiz->id)
            ->count();

        $attempt = QuizAttempt::create([
            'account_id' => $account->id,
            'child_id' => $activeChild?->id,
            'quiz_id' => $quiz->id,
            'story_id' => $story->id,
            'attempt_number' => $previousCount + 1,
            'score' => 0,
            'max_score' => $quiz->questions->count(),
            'percentage' => 0,
            'status' => 'started',
            'started_at' => now(),
        ]);

        return ApiResponse::success([
            'attempt_id' => $attempt->id,
            'attempt_number' => $attempt->attempt_number,
            'questions' => $quiz->questions->map(fn ($q) => [
                'id' => $q->id,
                'question_type' => $q->question_type,
                'question_text' => $q->question_text,
                'options' => $q->options,
            ])->values(),
        ], 'تم تسجيل بداية المحاولة بنجاح', 201);
    }

    public function submit(Request $request, Story $story): JsonResponse
    {
        if (! $story->is_active) {
            return ApiResponse::error('القصة غير متاحة.', 404);
        }

        $account = $request->user();
        /** @var Child|null $activeChild */
        $activeChild = $request->attributes->get('active_child');
        [$activeSub, $allowedAgeGroups] = $this->storyAccess->resolveAccessContext($account);

        if ($this->storyAccess->isStoryLocked($story, $account, $activeSub, $allowedAgeGroups)) {
            return ApiResponse::error('غير مصرح لك بإرسال إجابات هذه القصة.', 403);
        }

        $quiz = Quiz::query()->with('questions')->where('story_id', $story->id)->where('is_active', true)->first();
        if (! $quiz) {
            return ApiResponse::error('هذا الاختبار غير متاح حالياً.', 404);
        }

        $validated = $request->validate([
            'attempt_id' => ['nullable', 'integer'],
            'answers' => ['required', 'array'],
            'answers.*' => ['required', 'string'],
        ]);

        $questions = $quiz->questions;
        $submitted = $validated['answers'];

        foreach ($questions as $question) {
            if (! array_key_exists((string) $question->id, $submitted) || trim((string) $submitted[(string) $question->id]) === '') {
                return ApiResponse::validationError([
                    'answers' => ['يرجى الإجابة على جميع الأسئلة.'],
                ], 'يرجى الإجابة على جميع الأسئلة.');
            }
        }

        $score = 0;
        foreach ($questions as $question) {
            $answer = trim((string) $submitted[(string) $question->id]);
            if ($answer === trim((string) $question->correct_answer)) {
                $score++;
            }
        }

        $maxScore = $questions->count();
        $percentage = $maxScore > 0 ? round(($score / $maxScore) * 100, 2) : 0.0;

        $result = DB::transaction(function () use ($account, $activeChild, $quiz, $story, $validated, $score, $maxScore, $percentage): array {
            $previousHighest = (int) (QuizAttempt::query()
                ->where('account_id', $account->id)
                ->where('child_id', $activeChild?->id)
                ->where('quiz_id', $quiz->id)
                ->where('status', 'completed')
                ->max('score') ?? 0);

            $attempt = null;
            if (! empty($validated['attempt_id'])) {
                $existingAttempt = QuizAttempt::query()
                    ->where('id', $validated['attempt_id'])
                    ->where('account_id', $account->id)
                    ->where('child_id', $activeChild?->id)
                    ->where('quiz_id', $quiz->id)
                    ->lockForUpdate()
                    ->first();

                if ($existingAttempt && $existingAttempt->status === 'completed') {
                    return ['conflict' => true];
                }

                if ($existingAttempt && $existingAttempt->status === 'started') {
                    $attempt = $existingAttempt;
                }
            }

            if ($attempt) {
                $attempt->update([
                    'score' => $score,
                    'max_score' => $maxScore,
                    'percentage' => $percentage,
                    'status' => 'completed',
                    'completed_at' => now(),
                ]);
            } else {
                $previousCount = QuizAttempt::query()
                    ->where('account_id', $account->id)
                    ->where('child_id', $activeChild?->id)
                    ->where('quiz_id', $quiz->id)
                    ->count();

                $attempt = QuizAttempt::create([
                    'account_id' => $account->id,
                    'child_id' => $activeChild?->id,
                    'quiz_id' => $quiz->id,
                    'story_id' => $story->id,
                    'attempt_number' => $previousCount + 1,
                    'score' => $score,
                    'max_score' => $maxScore,
                    'percentage' => $percentage,
                    'status' => 'completed',
                    'started_at' => now(),
                    'completed_at' => now(),
                ]);
            }

            ReadingActivity::query()
                ->where('account_id', $account->id)
                ->where('child_id', $activeChild?->id)
                ->where('story_id', $story->id)
                ->update(['status' => 'completed', 'completed_at' => now()]);

            if ($activeChild) {
                $activeChild->update(['last_activity_at' => now()]);
            }

            $attemptsCount = QuizAttempt::query()
                ->where('account_id', $account->id)
                ->where('child_id', $activeChild?->id)
                ->where('quiz_id', $quiz->id)
                ->where('status', 'completed')
                ->count();

            return [
                'attempt_id' => $attempt->id,
                'score' => $score,
                'max_score' => $maxScore,
                'percentage' => $percentage,
                'attempts_count' => $attemptsCount,
                'previous_highest_score' => $previousHighest,
                'highest_score' => max($previousHighest, $score),
            ];
        });

        if (! empty($result['conflict'])) {
            return ApiResponse::error('تم إرسال هذه المحاولة مسبقاً.', 409);
        }

        $newlyAwarded = $this->badgeAwardService->awardForActor($account, $activeChild);
        $result['newly_awarded_badges'] = collect($newlyAwarded)->map(fn ($b) => [
            'id' => $b->id,
            'name' => $b->name,
            'description' => $b->description,
        ])->values()->all();
        $result['badges_count'] = $activeChild ? $activeChild->fresh()->badges_count : $account->fresh()->badges_count;

        return ApiResponse::success($result, 'تم حفظ نتيجة الاختبار بنجاح');
    }

    public function attempts(Request $request): JsonResponse
    {
        $account = $request->user();
        /** @var Child|null $activeChild */
        $activeChild = $request->attributes->get('active_child');

        $query = QuizAttempt::query()
            ->with('story')
            ->where('account_id', $account->id)
            ->where('child_id', $activeChild?->id)
            ->where('status', 'completed');

        if ($level = $request->query('level')) {
            $query->whereHas('story', fn ($q) => $q->where('level_name', $level));
        }

        if ($outcome = $request->query('outcome')) {
            $query->whereHas('story', fn ($q) => $q->where('outcome_name', $outcome));
        }

        if ($indicator = $request->query('indicator')) {
            $query->whereHas('story', fn ($q) => $q->where('indicator_name', $indicator));
        }

        $grouped = $query->get()->groupBy('quiz_id')->map(function ($rows) {
            $latest = $rows->sortByDesc('id')->first();
            $story = $latest->story;

            return [
                'quiz_id' => $latest->quiz_id,
                'story_id' => $latest->story_id,
                'story_title' => $story?->title ?? '',
                'level_name' => $story?->level_name ?? '',
                'outcome_name' => $story?->outcome_name ?? '',
                'indicator_name' => $story?->indicator_name ?? '',
                'attempts_count' => $rows->count(),
                'last_score' => (int) $latest->score,
                'highest_score' => (int) $rows->max('score'),
                'max_score' => (int) $latest->max_score,
                'last_attempt_at' => $latest->completed_at?->toIso8601String(),
            ];
        })->values();

        return ApiResponse::success($grouped, 'تم جلب سجل المحاولات بنجاح');
    }
}
