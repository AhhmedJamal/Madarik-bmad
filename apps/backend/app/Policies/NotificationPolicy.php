<?php

namespace App\Policies;

use App\Models\Account;
use App\Models\Notification;

class NotificationPolicy
{
    public function update(Account $account, Notification $notification): bool
    {
        return (int) $notification->account_id === (int) $account->id;
    }
}
