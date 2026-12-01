<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Badge;
use App\Models\Child;
use App\Models\UserBadge;
use App\Services\Reading\BadgeAwardService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BadgeController extends Controller
{
    public function __construct(private readonly BadgeAwardService $badgeService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $account = $request->user();
        /** @var Child|null $activeChild */
        $activeChild = $request->attributes->get('active_child');

        $earned = UserBadge::query()
            ->with('badge')
            ->where('account_id', $account->id)
            ->where('child_id', $activeChild?->id)
            ->orderByDesc('awarded_at')
            ->get();

        $earnedIds = $earned->pluck('badge_id')->all();

        $milestones = Badge::query()
            ->where('is_active', true)
            ->orderBy('required_quizzes_count')
            ->get()
            ->map(fn (Badge $b) => [
                'id' => $b->id,
                'name' => $b->name,
                'description' => $b->description,
                'icon_key' => $b->icon_key,
                'required_quizzes_count' => $b->required_quizzes_count,
                'earned' => in_array($b->id, $earnedIds, true),
            ]);

        return ApiResponse::success([
            'badges_count' => $activeChild ? $activeChild->badges_count : $account->badges_count,
            'earned_badges' => $earned->map(fn (UserBadge $ub) => [
                'id' => $ub->badge_id,
                'name' => $ub->badge?->name,
                'description' => $ub->badge?->description,
                'awarded_at' => $ub->awarded_at?->toIso8601String(),
            ]),
            'milestones' => $milestones,
        ], 'تم جلب الأوسمة بنجاح');
    }

    public function awardRetroactive(): JsonResponse
    {
        $awardedCount = $this->badgeService->awardRetroactively();

        return ApiResponse::success([
            'awarded_count' => $awardedCount,
        ], 'تم تشغيل مهمة منح الأوسمة بأثر رجعي بنجاح');
    }
}
