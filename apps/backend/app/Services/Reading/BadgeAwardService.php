<?php

namespace App\Services\Reading;

use App\Models\Account;
use App\Models\Badge;
use App\Models\Child;
use App\Models\Notification;
use App\Models\QuizAttempt;
use App\Models\UserBadge;
use Illuminate\Support\Facades\DB;

class BadgeAwardService
{
    /**
     * Evaluate and idempotently award eligible active badges for an actor.
     *
     * @return array<int, Badge>
     */
    public function awardForActor(Account $account, ?Child $child): array
    {
        $completedQuizzesCount = QuizAttempt::query()
            ->where('account_id', $account->id)
            ->where('child_id', $child?->id)
            ->where('status', 'completed')
            ->distinct('quiz_id')
            ->count('quiz_id');

        if ($completedQuizzesCount === 0) {
            return [];
        }

        $eligibleBadges = Badge::query()
            ->where('is_active', true)
            ->where('required_quizzes_count', '<=', $completedQuizzesCount)
            ->orderBy('required_quizzes_count')
            ->get();

        $newlyAwarded = [];

        DB::transaction(function () use ($account, $child, $eligibleBadges, &$newlyAwarded): void {
            foreach ($eligibleBadges as $badge) {
                $existing = UserBadge::query()
                    ->where('account_id', $account->id)
                    ->where('child_id', $child?->id)
                    ->where('badge_id', $badge->id)
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    continue;
                }

                UserBadge::create([
                    'account_id' => $account->id,
                    'child_id' => $child?->id,
                    'badge_id' => $badge->id,
                    'awarded_at' => now(),
                ]);

                Notification::create([
                    'account_id' => $account->id,
                    'child_id' => $child?->id,
                    'type' => 'badge_awarded',
                    'title' => "مبروك! حصلت على وسام {$badge->name}",
                    'body' => "أتممت {$badge->required_quizzes_count} اختبارات وحصلت على وسام {$badge->name}.",
                ]);

                $newlyAwarded[] = $badge;
            }

            if ($newlyAwarded !== []) {
                $totalBadges = UserBadge::query()
                    ->where('account_id', $account->id)
                    ->where('child_id', $child?->id)
                    ->count();

                if ($child) {
                    $child->update(['badges_count' => $totalBadges]);
                } else {
                    $account->update(['badges_count' => $totalBadges]);
                }
            }
        });

        return $newlyAwarded;
    }

    /**
     * Evaluate all historical completed quiz actors and award newly qualifying badges.
     */
    public function awardRetroactively(): int
    {
        $actors = QuizAttempt::query()
            ->where('status', 'completed')
            ->select('account_id', 'child_id')
            ->distinct()
            ->get();

        $totalAwarded = 0;

        foreach ($actors as $actor) {
            $account = Account::query()->find($actor->account_id);
            if (! $account) {
                continue;
            }
            $child = null;
            if ($actor->child_id !== null) {
                $child = Child::query()->find($actor->child_id);
                if (! $child) {
                    continue;
                }
            }
            $totalAwarded += count($this->awardForActor($account, $child));
        }

        return $totalAwarded;
    }
}
