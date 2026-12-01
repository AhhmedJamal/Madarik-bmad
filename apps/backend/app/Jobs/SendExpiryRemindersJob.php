<?php

namespace App\Jobs;

use App\Models\Notification;
use App\Models\Subscription;
use Carbon\Carbon;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class SendExpiryRemindersJob implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        $now = now();

        $this->expireDueSubscriptions($now);

        $threeDays = $now->copy()->addDays(3);
        $sevenDays = $now->copy()->addDays(7);

        $this->processReminderWindow(
            $now,
            $now,
            $threeDays,
            'reminded_3d_at',
            'تذكير أخير: اشتراكك ينتهي خلال 3 أيام',
            'ينتهي اشتراك %s خلال 3 أيام. جدد يدوياً من صفحة الاشتراك للاستمرار.'
        );

        $this->processReminderWindow(
            $now,
            $threeDays,
            $sevenDays,
            'reminded_7d_at',
            'تذكير بقرب انتهاء الاشتراك (7 أيام)',
            'ينتهي اشتراك %s خلال 7 أيام. يمكنك التجديد يدوياً من صفحة الاشتراك.'
        );
    }

    private function expireDueSubscriptions(Carbon $now): void
    {
        Subscription::query()
            ->with('package')
            ->where('status', 'active')
            ->whereNotNull('ends_at')
            ->where('ends_at', '<=', $now)
            ->chunkById(100, function ($subscriptions) use ($now): void {
                foreach ($subscriptions as $subscription) {
                    DB::transaction(function () use ($subscription, $now): void {
                        $locked = Subscription::query()->lockForUpdate()->find($subscription->id);
                        if (! $locked || $locked->status !== 'active') {
                            return;
                        }

                        $shouldNotify = $locked->expired_notified_at === null;
                        $locked->update([
                            'status' => 'expired',
                            'expired_notified_at' => $locked->expired_notified_at ?? $now,
                        ]);

                        if ($shouldNotify) {
                            $packageName = $subscription->package?->name ?? 'الاشتراك';
                            Notification::create([
                                'account_id' => $locked->account_id,
                                'type' => 'subscription_expired',
                                'title' => 'انتهى اشتراكك الحالي',
                                'body' => "انتهت صلاحية اشتراك {$packageName}. يمكنك التجديد يدوياً من صفحة الاشتراك.",
                            ]);
                        }
                    });
                }
            });
    }

    private function processReminderWindow(
        Carbon $now,
        Carbon $minEnd,
        Carbon $maxEnd,
        string $column,
        string $title,
        string $bodyTemplate
    ): void {
        Subscription::query()
            ->with('package')
            ->where('status', 'active')
            ->whereNotNull('ends_at')
            ->where('ends_at', '>', $minEnd)
            ->where('ends_at', '<=', $maxEnd)
            ->whereNull($column)
            ->chunkById(100, function ($subscriptions) use ($now, $column, $title, $bodyTemplate): void {
                foreach ($subscriptions as $subscription) {
                    DB::transaction(function () use ($subscription, $now, $column, $title, $bodyTemplate): void {
                        $locked = Subscription::query()->lockForUpdate()->find($subscription->id);
                        if (! $locked || $locked->{$column} !== null) {
                            return;
                        }

                        $locked->update([$column => $now]);

                        $packageName = $subscription->package?->name ?? 'الاشتراك';
                        Notification::create([
                            'account_id' => $locked->account_id,
                            'type' => 'subscription_reminder',
                            'title' => $title,
                            'body' => sprintf($bodyTemplate, $packageName),
                        ]);
                    });
                }
            });
    }
}
