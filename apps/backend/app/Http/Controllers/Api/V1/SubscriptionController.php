<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Subscription\CheckoutRequest;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Subscription;
use App\Services\Payment\PaymentGatewayFactory;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SubscriptionController extends Controller
{
    public function __construct(private readonly PaymentGatewayFactory $gatewayFactory)
    {
    }

    public function checkout(CheckoutRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $account = $request->user();
        $gatewayName = $validated['gateway'] ?? 'moyasar';

        $package = Package::query()->find($validated['package_id']);

        if (! $package || ! $package->is_active || $package->audience !== 'individual') {
            return ApiResponse::validationError([
                'package_id' => ['الباقة المختارة غير متاحة للاشتراك الإلكتروني.'],
            ], 'الباقة المختارة غير متاحة للاشتراك الإلكتروني.');
        }

        $idempotencyKey = $validated['idempotency_key'] ?? (string) Str::uuid();

        $existingPayment = Payment::query()
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($existingPayment) {
            if ((int) $existingPayment->account_id !== (int) $account->id) {
                return ApiResponse::error('مفتاح عدم التكرار مستخدم مسبقاً.', 409);
            }

            $session = $this->gatewayFactory
                ->make($existingPayment->gateway)
                ->initiateCheckout($existingPayment, $package);

            return ApiResponse::success([
                'subscription_id' => $existingPayment->subscription_id,
                'payment_id' => $existingPayment->id,
                'idempotency_key' => $existingPayment->idempotency_key,
                'checkout' => $session,
            ], 'تم استرجاع جلسة الدفع المعلقة بنجاح');
        }

        [$subscription, $payment] = DB::transaction(function () use ($account, $package, $gatewayName, $idempotencyKey): array {
            $subscription = Subscription::create([
                'account_id' => $account->id,
                'package_id' => $package->id,
                'status' => 'pending',
            ]);

            $payment = Payment::create([
                'account_id' => $account->id,
                'subscription_id' => $subscription->id,
                'gateway' => $gatewayName,
                'idempotency_key' => $idempotencyKey,
                'amount' => $package->price,
                'currency' => $package->currency,
                'status' => 'pending',
            ]);

            return [$subscription, $payment];
        });

        $session = $this->gatewayFactory
            ->make($gatewayName)
            ->initiateCheckout($payment, $package);

        return ApiResponse::success([
            'subscription_id' => $subscription->id,
            'payment_id' => $payment->id,
            'idempotency_key' => $payment->idempotency_key,
            'checkout' => $session,
        ], 'تم إنشاء جلسة الدفع بنجاح', 201);
    }

    public function show(Request $request): JsonResponse
    {
        $account = $request->user();

        $subscription = Subscription::query()
            ->with('package')
            ->where('account_id', $account->id)
            ->whereIn('status', ['active', 'lifetime', 'expired'])
            ->latest('id')
            ->first();

        if (! $subscription) {
            return ApiResponse::success([
                'status' => 'none',
                'remaining_days' => 0,
                'can_renew' => $account->role !== 'school_student',
                'manual_renewal_only' => true,
                'subscription' => null,
            ], 'ليس لديك اشتراك نشط حالياً');
        }

        $isLifetime = $subscription->status === 'lifetime';
        $isExpired = ! $isLifetime && ($subscription->status === 'expired' || ($subscription->ends_at && $subscription->ends_at->isPast()));
        $remainingDays = ($isLifetime || $isExpired || ! $subscription->ends_at)
            ? 0
            : (int) max(0, now()->startOfDay()->diffInDays($subscription->ends_at->copy()->startOfDay(), false));

        $computedStatus = match (true) {
            $isLifetime => 'lifetime',
            $isExpired => 'expired',
            $remainingDays <= 7 => 'expiring_soon',
            default => 'active',
        };

        $canRenew = ! $isLifetime && $account->role !== 'school_student';

        return ApiResponse::success([
            'status' => $computedStatus,
            'remaining_days' => $remainingDays,
            'can_renew' => $canRenew,
            'manual_renewal_only' => true,
            'subscription' => [
                'id' => $subscription->id,
                'status' => $subscription->status,
                'starts_at' => $subscription->starts_at?->toIso8601String(),
                'ends_at' => $subscription->ends_at?->toIso8601String(),
                'package' => [
                    'id' => $subscription->package->id,
                    'name' => $subscription->package->name,
                    'duration_type' => $subscription->package->duration_type,
                    'age_groups' => $subscription->package->age_groups,
                    'price' => (float) $subscription->package->price,
                    'currency' => $subscription->package->currency,
                ],
            ],
        ], 'تم جلب حالة الاشتراك بنجاح');
    }

    public function history(Request $request): JsonResponse
    {
        $account = $request->user();
        $statusFilter = $request->query('status');

        $query = Subscription::query()
            ->with('package')
            ->leftJoin('payments', 'payments.subscription_id', '=', 'subscriptions.id')
            ->select('subscriptions.*', 'payments.gateway', 'payments.gateway_transaction_id', 'payments.amount', 'payments.currency')
            ->where('subscriptions.account_id', $account->id)
            ->where('subscriptions.status', '!=', 'pending');

        if (in_array($statusFilter, ['active', 'expired', 'cancelled_renewal', 'lifetime'], true)) {
            $query->where('subscriptions.status', $statusFilter);
        }

        $paginated = $query->orderByDesc('subscriptions.id')->paginate(15);

        $items = collect($paginated->items())->map(fn (Subscription $sub) => [
            'id' => $sub->id,
            'package_name' => $sub->package->name,
            'duration_type' => $sub->package->duration_type,
            'age_groups' => $sub->package->age_groups,
            'price' => (float) ($sub->amount ?? $sub->package->price),
            'currency' => $sub->currency ?? $sub->package->currency,
            'starts_at' => $sub->starts_at?->toIso8601String(),
            'ends_at' => $sub->ends_at?->toIso8601String(),
            'status' => $sub->status,
            'cancelled_reason' => $sub->cancelled_reason,
            'gateway' => $sub->gateway,
            'transaction_id' => $sub->gateway_transaction_id,
        ]);

        return ApiResponse::success($items, 'تم جلب تاريخ الباقات بنجاح', 200, [
            'current_page' => $paginated->currentPage(),
            'per_page' => $paginated->perPage(),
            'total' => $paginated->total(),
        ]);
    }
}
