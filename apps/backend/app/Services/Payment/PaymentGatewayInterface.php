<?php

namespace App\Services\Payment;

use App\Models\Package;
use App\Models\Payment;
use Illuminate\Http\Request;

interface PaymentGatewayInterface
{
    /**
     * Create a checkout session payload for the given pending payment and package.
     *
     * @return array{gateway: string, checkout_url: string, session_id: string, merchant_label: string, amount_halalas: int, currency: string}
     */
    public function initiateCheckout(Payment $payment, Package $package): array;

    /**
     * Verify incoming webhook signature.
     */
    public function verifyWebhookSignature(Request $request): bool;

    /**
     * Extract normalized webhook data: idempotency_key, transaction_id, status, payload.
     *
     * @return array{idempotency_key: string, transaction_id: string, status: string, payload: array<string, mixed>}
     */
    public function parseWebhook(Request $request): array;
}
