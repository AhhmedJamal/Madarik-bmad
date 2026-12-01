<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Child;
use App\Models\QuizAttempt;
use App\Models\ReadingActivity;
use App\Models\UserBadge;
use App\Support\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResultController extends Controller
{
    /**
     * P-23 (UC-16): Active child 4 KPIs + filtered activity/quiz records.
     */
    public function child(Request $request): JsonResponse
    {
        $account = $request->user();
        /** @var Child $activeChild */
        $activeChild = $request->attributes->get('active_child');

        $validated = $request->validate([
            'level' => ['nullable', 'string', 'max:100'],
            'outcome' => ['nullable', 'string', 'max:100'],
            'indicator' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $storiesRead = ReadingActivity::query()
            ->where('account_id', $account->id)
            ->where('child_id', $activeChild->id)
            ->distinct('story_id')
            ->count('story_id');

        $completedAttemptsQuery = QuizAttempt::query()
            ->where('account_id', $account->id)
            ->where('child_id', $activeChild->id)
            ->where('status', 'completed');

        $quizzesCompleted = (clone $completedAttemptsQuery)
            ->distinct('quiz_id')
            ->count('quiz_id');

        $averageScore = (clone $completedAttemptsQuery)->avg('percentage');
        $averageScoreRounded = $averageScore !== null ? round((float) $averageScore, 2) : 0.0;

        $earnedBadges = UserBadge::query()
            ->where('account_id', $account->id)
            ->where('child_id', $activeChild->id)
            ->count();

        $activitiesQuery = ReadingActivity::query()
            ->with('story')
            ->where('account_id', $account->id)
            ->where('child_id', $activeChild->id)
            ->whereHas('story', function ($q) use ($validated): void {
                if (isset($validated['level']) && $validated['level'] !== '') {
                    $q->where('level_name', $validated['level']);
                }
                if (isset($validated['outcome']) && $validated['outcome'] !== '') {
                    $q->where('outcome_name', $validated['outcome']);
                }
                if (isset($validated['indicator']) && $validated['indicator'] !== '') {
                    $q->where('indicator_name', $validated['indicator']);
                }
            })
            ->orderByDesc('updated_at');

        $perPage = (int) ($validated['per_page'] ?? 15);
        $paginated = $activitiesQuery->paginate($perPage);

        $storyIds = $paginated->getCollection()->pluck('story_id')->unique()->values()->all();
        $attemptsByStory = $storyIds === []
            ? collect()
            : QuizAttempt::query()
                ->where('account_id', $account->id)
                ->where('child_id', $activeChild->id)
                ->where('status', 'completed')
                ->whereIn('story_id', $storyIds)
                ->get()
                ->groupBy('story_id');

        $records = $paginated->getCollection()->map(function (ReadingActivity $activity) use ($attemptsByStory): array {
            $storyAttempts = $attemptsByStory->get($activity->story_id, collect());
            $highestPercentage = $storyAttempts->max('percentage');
            $lastActivity = collect([
                $activity->completed_at,
                $activity->started_at,
                $activity->updated_at,
                $storyAttempts->max('completed_at'),
            ])->filter()->max();

            return [
                'story_id' => $activity->story_id,
                'story_title' => $activity->story?->title ?? 'قصة',
                'level_name' => $activity->story?->level_name ?? '',
                'outcome_name' => $activity->story?->outcome_name ?? '',
                'indicator_name' => $activity->story?->indicator_name ?? '',
                'reading_status' => $activity->status,
                'attempts_count' => $storyAttempts->count(),
                'highest_score_percentage' => $highestPercentage !== null ? round((float) $highestPercentage, 2) : null,
                'last_activity_at' => $lastActivity?->toIso8601String(),
            ];
        })->values();

        return ApiResponse::success([
            'child' => [
                'id' => $activeChild->id,
                'name' => $activeChild->name,
                'age' => $activeChild->age,
                'age_group' => $activeChild->age_group,
                'badges_count' => $earnedBadges,
            ],
            'kpis' => [
                'stories_read' => $storiesRead,
                'quizzes_completed' => $quizzesCompleted,
                'average_score' => $averageScoreRounded,
                'earned_badges' => $earnedBadges,
            ],
            'records' => $records,
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ],
        ], 'تم جلب نتائج الطفل بنجاح');
    }

    /**
     * P-24 (UC-17): All children results summary ordered by latest activity descending.
     */
    public function children(Request $request): JsonResponse
    {
        $account = $request->user();

        $children = Child::query()
            ->where('account_id', $account->id)
            ->get();

        $childIds = $children->pluck('id')->all();
        if ($childIds === []) {
            return ApiResponse::success(['children' => []], 'تم جلب ملخص نتائج جميع الأطفال بنجاح');
        }

        $readingCounts = ReadingActivity::query()
            ->where('account_id', $account->id)
            ->whereIn('child_id', $childIds)
            ->selectRaw('child_id, COUNT(DISTINCT story_id) as stories_read, MAX(COALESCE(completed_at, started_at, updated_at)) as latest_reading_at')
            ->groupBy('child_id')
            ->get()
            ->keyBy('child_id');

        $quizStats = QuizAttempt::query()
            ->where('account_id', $account->id)
            ->whereIn('child_id', $childIds)
            ->where('status', 'completed')
            ->selectRaw('child_id, COUNT(DISTINCT quiz_id) as quizzes_completed, AVG(percentage) as avg_score, MAX(COALESCE(completed_at, updated_at)) as latest_quiz_at')
            ->groupBy('child_id')
            ->get()
            ->keyBy('child_id');

        $badgeCounts = UserBadge::query()
            ->where('account_id', $account->id)
            ->whereIn('child_id', $childIds)
            ->selectRaw('child_id, COUNT(*) as badges_count')
            ->groupBy('child_id')
            ->get()
            ->keyBy('child_id');

        $summaries = $children->map(function (Child $child) use ($readingCounts, $quizStats, $badgeCounts): array {
            $reading = $readingCounts->get($child->id);
            $quiz = $quizStats->get($child->id);
            $badges = $badgeCounts->get($child->id);

            $candidates = array_filter([
                $child->last_activity_at?->getTimestamp(),
                $reading?->latest_reading_at ? Carbon::parse((string) $reading->latest_reading_at)->getTimestamp() : null,
                $quiz?->latest_quiz_at ? Carbon::parse((string) $quiz->latest_quiz_at)->getTimestamp() : null,
            ]);

            $latestTimestamp = $candidates !== [] ? max($candidates) : null;

            return [
                'id' => $child->id,
                'name' => $child->name,
                'age' => $child->age,
                'age_group' => $child->age_group,
                'is_active' => $child->is_active,
                'stories_read' => (int) ($reading?->stories_read ?? 0),
                'quizzes_completed' => (int) ($quiz?->quizzes_completed ?? 0),
                'average_score' => $quiz?->avg_score !== null ? round((float) $quiz->avg_score, 2) : 0.0,
                'badges_count' => (int) ($badges?->badges_count ?? 0),
                'last_activity_at' => $latestTimestamp !== null ? date(DATE_ATOM, $latestTimestamp) : null,
                '_sort_ts' => $latestTimestamp ?? -1,
            ];
        })
            ->sortBy([
                ['_sort_ts', 'desc'],
                ['id', 'desc'],
            ])
            ->map(function (array $item): array {
                unset($item['_sort_ts']);

                return $item;
            })
            ->values();

        return ApiResponse::success([
            'children' => $summaries,
        ], 'تم جلب ملخص نتائج جميع الأطفال بنجاح');
    }

    /**
     * AC-11 (P-23): Stream active child's filtered results as a valid .xlsx attachment.
     */
    public function export(Request $request): StreamedResponse
    {
        $account = $request->user();
        /** @var Child $activeChild */
        $activeChild = $request->attributes->get('active_child');

        $validated = $request->validate([
            'level' => ['nullable', 'string', 'max:100'],
            'outcome' => ['nullable', 'string', 'max:100'],
            'indicator' => ['nullable', 'string', 'max:100'],
        ]);

        $filename = "child-results-{$activeChild->id}.xlsx";

        return response()->streamDownload(function () use ($account, $activeChild, $validated): void {
            $writer = new Writer();
            $writer->openToFile('php://output');

            $writer->addRow(Row::fromValues([
                'عنوان القصة',
                'المستوى',
                'المخرج',
                'المؤشر',
                'حالة القراءة',
                'عدد المحاولات',
                'أعلى نتيجة (%)',
                'تاريخ آخر نشاط',
            ]));

            ReadingActivity::query()
                ->with('story')
                ->where('account_id', $account->id)
                ->where('child_id', $activeChild->id)
                ->whereHas('story', function ($q) use ($validated): void {
                    if (isset($validated['level']) && $validated['level'] !== '') {
                        $q->where('level_name', $validated['level']);
                    }
                    if (isset($validated['outcome']) && $validated['outcome'] !== '') {
                        $q->where('outcome_name', $validated['outcome']);
                    }
                    if (isset($validated['indicator']) && $validated['indicator'] !== '') {
                        $q->where('indicator_name', $validated['indicator']);
                    }
                })
                ->orderBy('id')
                ->chunkById(200, function ($activities) use ($account, $activeChild, $writer): void {
                    $storyIds = $activities->pluck('story_id')->unique()->values()->all();
                    $attemptsByStory = $storyIds === []
                        ? collect()
                        : QuizAttempt::query()
                            ->where('account_id', $account->id)
                            ->where('child_id', $activeChild->id)
                            ->where('status', 'completed')
                            ->whereIn('story_id', $storyIds)
                            ->get()
                            ->groupBy('story_id');

                    foreach ($activities as $activity) {
                        $storyAttempts = $attemptsByStory->get($activity->story_id, collect());
                        $highestPercentage = $storyAttempts->max('percentage');
                        $lastActivity = collect([
                            $activity->completed_at,
                            $activity->started_at,
                            $activity->updated_at,
                            $storyAttempts->max('completed_at'),
                        ])->filter()->max();

                        $statusText = match ($activity->status) {
                            'completed' => 'مكتملة',
                            'in_progress', 'started' => 'قيد القراءة',
                            default => (string) $activity->status,
                        };

                        $writer->addRow(Row::fromValues([
                            $this->sanitizeSpreadsheetCell($activity->story?->title ?? 'قصة'),
                            $this->sanitizeSpreadsheetCell($activity->story?->level_name ?? ''),
                            $this->sanitizeSpreadsheetCell($activity->story?->outcome_name ?? ''),
                            $this->sanitizeSpreadsheetCell($activity->story?->indicator_name ?? ''),
                            $statusText,
                            $storyAttempts->count(),
                            $highestPercentage !== null ? round((float) $highestPercentage, 2) : 'لم يُحل',
                            $lastActivity ? $lastActivity->format('Y-m-d H:i:s') : '',
                        ]));
                    }
                });

            $writer->close();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function sanitizeSpreadsheetCell(?string $value): string
    {
        $str = (string) ($value ?? '');
        if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str) === 1) {
            return "'" . $str;
        }

        return $str;
    }
}
