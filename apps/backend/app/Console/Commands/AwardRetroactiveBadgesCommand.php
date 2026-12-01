<?php

namespace App\Console\Commands;

use App\Services\Reading\BadgeAwardService;
use Illuminate\Console\Command;

class AwardRetroactiveBadgesCommand extends Command
{
    protected $signature = 'badges:award-retroactive';

    protected $description = 'Evaluate existing completed quizzes and award newly qualifying milestone badges.';

    public function handle(BadgeAwardService $badgeService): int
    {
        $count = $badgeService->awardRetroactively();
        $this->info("Awarded {$count} retroactive badge(s).");

        return self::SUCCESS;
    }
}
