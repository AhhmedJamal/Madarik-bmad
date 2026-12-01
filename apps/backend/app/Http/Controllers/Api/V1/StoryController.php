<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Child;
use App\Models\ReadingActivity;
use App\Models\Story;
use App\Models\Subscription;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class StoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $account = $request->user();
        $activeChild = $request->attributes->get('active_child');
        [$activeSub, $allowedAgeGroups] = $this->resolveAccessContext($account);

        $query = Story::query()->where('is_active', true);

        if ($level = $request->query('level')) {
            $query->where('level_name', $level);
        }

        if ($ageGroup = $request->query('age_group')) {
            $query->where('age_group', $ageGroup);
        }

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $stories = $query->orderBy('sort_order')->orderBy('id')->get();

        $activities = ReadingActivity::query()
            ->where('account_id', $account->id)
            ->when($activeChild, fn ($q) => $q->where('child_id', $activeChild->id))
            ->whereIn('story_id', $stories->pluck('id'))
            ->get()
            ->keyBy('story_id');

        $payload = $stories->map(function (Story $story) use ($account, $activeSub, $allowedAgeGroups, $activities) {
            $isLocked = $this->isStoryLocked($story, $account, $activeSub, $allowedAgeGroups);
            $activity = $activities->get($story->id);

            return [
                'id' => $story->id,
                'code' => $story->code,
                'title' => $story->title,
                'thumbnail_key' => $story->thumbnail_key,
                'access_type' => $story->access_type,
                'age_group' => $story->age_group,
                'level_name' => $story->level_name,
                'outcome_name' => $story->outcome_name,
                'indicator_name' => $story->indicator_name,
                'is_locked' => $isLocked,
                'upgrade_required' => $isLocked,
                'reading_status' => $activity?->status ?? 'not_started',
            ];
        });

        return ApiResponse::success([
            'stories' => $payload,
            'has_active_subscription' => $activeSub !== null,
            'package_age_groups' => $allowedAgeGroups,
        ], 'تم جلب مكتبة القصص بنجاح');
    }

    public function show(Request $request, Story $story): JsonResponse
    {
        if (! $story->is_active) {
            return ApiResponse::error('القصة غير متاحة.', 404);
        }

        $account = $request->user();
        /** @var Child|null $activeChild */
        $activeChild = $request->attributes->get('active_child');
        [$activeSub, $allowedAgeGroups] = $this->resolveAccessContext($account);
        $isLocked = $this->isStoryLocked($story, $account, $activeSub, $allowedAgeGroups);

        $activity = ReadingActivity::query()
            ->where('account_id', $account->id)
            ->when($activeChild, fn ($q) => $q->where('child_id', $activeChild->id))
            ->where('story_id', $story->id)
            ->first();

        return ApiResponse::success([
            'id' => $story->id,
            'code' => $story->code,
            'title' => $story->title,
            'thumbnail_key' => $story->thumbnail_key,
            'cover_photo_key' => $story->cover_photo_key,
            'access_type' => $story->access_type,
            'age_group' => $story->age_group,
            'level_name' => $story->level_name,
            'outcome_name' => $story->outcome_name,
            'indicator_name' => $story->indicator_name,
            'has_pdf' => $story->pdf_key !== null && $story->pdf_key !== '',
            'is_locked' => $isLocked,
            'upgrade_required' => $isLocked,
            'reading_status' => $activity?->status ?? 'not_started',
            'blocks' => $isLocked ? [] : $story->blocks()->get(['id', 'block_type', 'content', 'media_key', 'sort_order']),
        ], 'تم جلب تفاصيل القصة بنجاح');
    }

    public function startReading(Request $request, Story $story): JsonResponse
    {
        if (! $story->is_active) {
            return ApiResponse::error('القصة غير متاحة.', 404);
        }

        $account = $request->user();
        /** @var Child|null $activeChild */
        $activeChild = $request->attributes->get('active_child');
        [$activeSub, $allowedAgeGroups] = $this->resolveAccessContext($account);

        if ($this->isStoryLocked($story, $account, $activeSub, $allowedAgeGroups)) {
            return ApiResponse::error('يرجى الاشتراك في باقة مناسبة لفتح هذه القصة.', 403);
        }

        $activity = ReadingActivity::query()->firstOrCreate(
            [
                'account_id' => $account->id,
                'child_id' => $activeChild?->id,
                'story_id' => $story->id,
            ],
            [
                'status' => 'in_progress',
                'started_at' => now(),
            ]
        );

        if ($activeChild) {
            $activeChild->update(['last_activity_at' => now()]);
        }

        return ApiResponse::success([
            'story_id' => $story->id,
            'child_id' => $activeChild?->id,
            'reading_status' => $activity->status,
            'started_at' => $activity->started_at?->toIso8601String(),
        ], 'تم تسجيل بدء القراءة بنجاح');
    }

    public function pdfDownload(Request $request, Story $story): JsonResponse
    {
        if (! $story->is_active) {
            return ApiResponse::error('القصة غير متاحة.', 404);
        }

        $account = $request->user();
        [$activeSub, $allowedAgeGroups] = $this->resolveAccessContext($account);

        if ($this->isStoryLocked($story, $account, $activeSub, $allowedAgeGroups)) {
            return ApiResponse::error('غير مصرح لك بتحميل هذه القصة — يرجى الاشتراك.', 403);
        }

        if (! $story->pdf_key) {
            return ApiResponse::error('ملف PDF غير متوفر لهذه القصة.', 404);
        }

        $filename = $story->code.'.pdf';
        $url = Storage::disk('s3')->temporaryUrl(
            $story->pdf_key,
            now()->addMinutes(5),
            ['ResponseContentDisposition' => 'attachment; filename="'.$filename.'"']
        );

        return ApiResponse::success([
            'download_url' => $url,
            'filename' => $filename,
            'disposition' => 'attachment',
        ], 'تم تجهيز رابط تحميل PDF بنجاح');
    }

    /**
     * @return array{0: Subscription|null, 1: array<int, string>}
     */
    private function resolveAccessContext(Account $account): array
    {
        $activeSub = Subscription::query()
            ->with('package')
            ->where('account_id', $account->id)
            ->whereIn('status', ['active', 'lifetime'])
            ->where(function ($q): void {
                $q->whereNull('ends_at')->orWhere('ends_at', '>', now());
            })
            ->latest('id')
            ->first();

        $allowedAgeGroups = match ($account->role) {
            'school_student' => $account->school_age_group ? [$account->school_age_group] : [],
            'parent' => $activeSub?->package?->age_groups ?? [],
            default => [],
        };

        return [$activeSub, $allowedAgeGroups];
    }

    /**
     * @param  array<int, string>  $allowedAgeGroups
     */
    private function isStoryLocked(Story $story, Account $account, ?Subscription $activeSub, array $allowedAgeGroups): bool
    {
        if ($story->access_type === 'free') {
            return false;
        }

        if ($account->role === 'school_student') {
            return ! in_array($story->age_group, $allowedAgeGroups, true);
        }

        return $activeSub === null || ! in_array($story->age_group, $allowedAgeGroups, true);
    }
}
