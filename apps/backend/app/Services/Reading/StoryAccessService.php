<?php

namespace App\Services\Reading;

use App\Models\Account;
use App\Models\Story;
use App\Models\Subscription;

class StoryAccessService
{
    /**
     * @return array{0: Subscription|null, 1: array<int, string>}
     */
    public function resolveAccessContext(Account $account): array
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
    public function isStoryLocked(Story $story, Account $account, ?Subscription $activeSub, array $allowedAgeGroups): bool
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
