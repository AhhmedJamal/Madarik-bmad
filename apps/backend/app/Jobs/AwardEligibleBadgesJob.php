<?php

namespace App\Jobs;

use App\Models\Account;
use App\Models\Child;
use App\Services\Reading\BadgeAwardService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class AwardEligibleBadgesJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $accountId,
        public readonly ?int $childId = null,
    ) {
    }

    public function handle(BadgeAwardService $badgeService): void
    {
        $account = Account::query()->find($this->accountId);
        if (! $account) {
            return;
        }

        $child = null;
        if ($this->childId !== null) {
            $child = Child::query()->find($this->childId);
            if (! $child) {
                return;
            }
        }
        $badgeService->awardForActor($account, $child);
    }
}
