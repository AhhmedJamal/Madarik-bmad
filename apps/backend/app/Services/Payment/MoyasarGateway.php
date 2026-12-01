<?php

namespace App\Services\Payment;

use App\Models\Package;
use App\Models\Payment;
use Illuminate\Http\Request;

class MoyasarGateway implements PaymentGatewayInterface
{
    /**
     * Critical Moyasar rule: merchant_label must remain strictly English ("Madarek Reading").
     */
    public const MERCHANT_LABEL = 'Madarek Reading';

    public function initiateCheckout(Payment $payment, Package $package): array
    {
        $sessionId = 'moyasar_'.$payment->idempotency_key;

        return [
            'gateway' => 'moyasar',
            'checkout_url' => config('services.moyasar.checkout_url', 'https://checkout.moyasar.com/pay').'/'.$sessionId,
            'session_id' => $sessionId,
            'merchant_label' => self::MERCHANT_LABEL,
            'amount_halalas' => (int) round(((float) $payment->amount) * 100),
            'currency' => $payment->currency,
        ];
    }

    public function verifyWebhookSignature(Request $request): bool
    {
        $signature = (string) $request->header('X-Moyasar-Signature', '');
        $secret = (string) config('services.moyasar.webhook_secret', 'test-moyasar-secret');

        if ($signature === '' || $secret === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $request->getContent(), $secret);

        return hash_equals($expected, $signature);
    }

    public function parseWebhook(Request $request): array
    {
        $payload = $request->all();

        return [
            'idempotency_key' => (string) data_get($payload, 'metadata.idempotency_key', data_get($payload, 'idempotency_key', '')),
            'transaction_id' => (string) data_get($payload, 'id', data_get($payload, 'transaction_id', '')),
            'status' => (string) data_get($payload, 'status', 'failed'),
            'payload' => $payload,
        ];
    }
}
