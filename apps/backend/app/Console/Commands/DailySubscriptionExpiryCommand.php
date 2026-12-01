<?php

namespace App\Console\Commands;

use App\Jobs\SendExpiryRemindersJob;
use Illuminate\Console\Command;

class DailySubscriptionExpiryCommand extends Command
{
    protected $signature = 'subscriptions:check-expiry';

    protected $description = 'Dispatch daily 08:00 AM subscription expiry reminders (7d/3d) and expiration checks.';

    public function handle(): int
    {
        SendExpiryRemindersJob::dispatch()->onConnection('redis')->onQueue('default');

        $this->info('Dispatched SendExpiryRemindersJob.');

        return self::SUCCESS;
    }
}
