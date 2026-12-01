<?php

namespace App\Services\Account;

use App\Models\Account;
use Illuminate\Support\Facades\DB;

class AccountLifecycleService
{
    /**
     * Soft-deactivate an account, snapshot children's active states, and revoke all tokens.
     */
    public function deactivate(Account $account): void
    {
        DB::transaction(function () use ($account): void {
            $locked = Account::query()->whereKey($account->id)->lockForUpdate()->first();
            if (! $locked || $locked->status === 'deactivated') {
                return;
            }

            $children = $locked->children()->lockForUpdate()->get();

            foreach ($children as $child) {
                $child->update([
                    'pre_parent_deactivation_status' => $child->status,
                    'status' => 'deactivated',
                ]);
            }

            $locked->update([
                'status' => 'deactivated',
                'last_active_child_id' => null,
            ]);

            $locked->tokens()->delete();
        });
    }

    /**
     * Reactivate a soft-deactivated account and restore each child's prior status snapshot.
     */
    public function reactivate(Account $account): void
    {
        DB::transaction(function () use ($account): void {
            $account->update(['status' => 'active']);

            $children = $account->children()
                ->whereNotNull('pre_parent_deactivation_status')
                ->lockForUpdate()
                ->get();

            foreach ($children as $child) {
                $child->update([
                    'status' => $child->pre_parent_deactivation_status,
                    'pre_parent_deactivation_status' => null,
                ]);
            }
        });
    }
}
