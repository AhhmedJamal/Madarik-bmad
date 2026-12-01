<?php

namespace App\Policies;

use App\Models\Account;
use App\Models\Child;

class ChildPolicy
{
    public function view(Account $account, Child $child): bool
    {
        return (int) $child->account_id === (int) $account->id;
    }

    public function update(Account $account, Child $child): bool
    {
        return (int) $child->account_id === (int) $account->id;
    }

    public function toggle(Account $account, Child $child): bool
    {
        return (int) $child->account_id === (int) $account->id;
    }

    public function switch(Account $account, Child $child): bool
    {
        return (int) $child->account_id === (int) $account->id && $child->status === 'active';
    }
}
