<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Subscription;
use App\Services\Payment\PaymentGatewayFactory;
use App\Support\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class WebhookController extends Controller
{
    public function __construct(private readonly PaymentGatewayFactory $gatewayFactory)
    {
    }

    public function handle(Request $request, string $gateway): JsonResponse
    {
        try {
            $adapter = $this->gatewayFactory->make($gateway);
        } catch (InvalidArgumentException) {
            return ApiResponse::error('بوابة الدفع غير مدعومة.', 404);
        }

        if (! $adapter->verifyWebhookSignature($request)) {
            return ApiResponse::error('توقيع Webhook غير صالح.', 401);
        }

        $parsed = $adapter->parseWebhook($request);
        $txId = $parsed['transaction_id'];
        $idempotencyKey = $parsed['idempotency_key'];

        if ($txId === '' || $idempotencyKey === '') {
            return ApiResponse::validationError([
                'webhook' => ['بيانات العملية ناقصة.'],
            ]);
        }

        $result = DB::transaction(function () use ($gateway, $txId, $idempotencyKey, $parsed): array {
            $alreadyProcessed = Payment::query()
                ->where('gateway', $gateway)
                ->where('gateway_transaction_id', $txId)
                ->lockForUpdate()
                ->first();

            if ($alreadyProcessed && $alreadyProcessed->status === 'paid') {
                return ['status' => 'idempotent', 'payment' => $alreadyProcessed];
            }

            $payment = Payment::query()
                ->where('idempotency_key', $idempotencyKey)
                ->lockForUpdate()
                ->first();

            if (! $payment) {
                return ['status' => 'not_found'];
            }

            if ($payment->status === 'paid') {
                return ['status' => 'idempotent', 'payment' => $payment];
            }

            if ($parsed['status'] !== 'paid') {
                $payment->update([
                    'gateway_transaction_id' => $txId,
                    'status' => in_array($parsed['status'], ['failed', 'cancelled', 'timed_out'], true)
                        ? $parsed['status']
                        : 'failed',
                    'raw_payload' => $parsed['payload'],
                ]);

                return ['status' => 'not_paid', 'payment' => $payment];
            }

            $payment->update([
                'gateway_transaction_id' => $txId,
                'status' => 'paid',
                'paid_at' => now(),
                'raw_payload' => $parsed['payload'],
            ]);

            $subscription = Subscription::query()->lockForUpdate()->findOrFail($payment->subscription_id);
            $package = Package::query()->findOrFail($subscription->package_id);
            $account = $subscription->account()->lockForUpdate()->firstOrFail();

            $currentActive = Subscription::query()
                ->where('account_id', $account->id)
                ->where('id', '!=', $subscription->id)
                ->where('status', 'active')
                ->where(function ($q): void {
                    $q->whereNull('ends_at')->orWhere('ends_at', '>', now());
                })
                ->lockForUpdate()
                ->latest('id')
                ->first();

            $startsAt = now();
            $baseDate = ($currentActive && $currentActive->ends_at)
                ? $currentActive->ends_at->copy()
                : $startsAt->copy();

            if ($currentActive) {
                $currentActive->update([
                    'status' => 'cancelled_renewal',
                    'cancelled_reason' => 'ملغاة بسبب تجديد باقة جديدة',
                ]);
            }

            $endsAt = $this->calculateEndDate($baseDate, $package);

            $subscription->update([
                'status' => $package->duration_type === 'lifetime' ? 'lifetime' : 'active',
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
            ]);

            if ($account->role === 'free_client') {
                $account->update(['role' => 'parent']);
            }

            Notification::create([
                'account_id' => $account->id,
                'type' => 'system',
                'title' => 'تم تفعيل اشتراكك بنجاح',
                'body' => "تم تفعيل اشتراك {$package->name} بنجاح عبر {$gateway}.",
            ]);

            return ['status' => 'activated', 'payment' => $payment];
        });

        if ($result['status'] === 'not_found') {
            return ApiResponse::error('العملية غير موجودة.', 404);
        }

        return ApiResponse::success([
            'processing_status' => $result['status'],
            'payment_id' => $result['payment']->id,
        ], 'تمت معالجة إشعار الدفع بنجاح');
    }

    private function calculateEndDate(Carbon $baseDate, Package $package): ?Carbon
    {
        $value = (int) ($package->duration_value ?? 0);

        return match ($package->duration_type) {
            'days', 'custom' => $baseDate->copy()->addDays($value),
            'months' => $baseDate->copy()->addMonths($value),
            'years' => $baseDate->copy()->addYears($value),
            'lifetime' => null,
            default => $baseDate->copy()->addDays($value),
        };
    }
}
