<?php

namespace App\Payments\Gateways;

use App\Models\Payment;
use App\Payments\CheckoutSession;
use App\Payments\InvalidWebhookException;
use App\Payments\PaymentGateway;
use App\Payments\WebhookEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Local stand-in for a real provider. It signs webhooks the way most gateways do:
 * HMAC-SHA256 over "timestamp.raw_body" with a shared secret, plus a freshness window
 * so a captured request cannot be replayed later.
 */
class SandboxGateway implements PaymentGateway
{
    /**
     * @param  array{secret?: string, checkout_url?: string, tolerance?: int}  $config
     */
    public function __construct(private readonly array $config) {}

    public function createCheckout(Payment $payment): CheckoutSession
    {
        $ref = 'sbx_'.Str::lower(Str::random(20));

        return new CheckoutSession($ref, rtrim($this->config['checkout_url'] ?? '', '/').'/'.$ref);
    }

    public function refund(Payment $payment, int $amount, string $idempotencyKey): string
    {
        // Deterministic per key, like a real provider replaying the same refund
        return 're_'.substr(hash('sha256', $payment->provider_ref.'|'.$idempotencyKey), 0, 20);
    }

    public function parseWebhook(Request $request): WebhookEvent
    {
        $timestamp = (string) $request->header('X-Sandbox-Timestamp');
        $signature = (string) $request->header('X-Sandbox-Signature');
        $body = $request->getContent();

        if (! ctype_digit($timestamp) || abs(time() - (int) $timestamp) > ($this->config['tolerance'] ?? 300)) {
            throw new InvalidWebhookException('Stale or missing timestamp.');
        }

        if (! hash_equals(self::sign($timestamp, $body, $this->secret()), $signature)) {
            throw new InvalidWebhookException('Bad signature.');
        }

        $data = json_decode($body, true);

        if (! is_array($data) || ! isset($data['id'], $data['type'], $data['data']['ref'], $data['data']['amount'])) {
            throw new InvalidWebhookException('Malformed payload.');
        }

        return new WebhookEvent(
            id: (string) $data['id'],
            type: (string) $data['type'],
            providerRef: (string) $data['data']['ref'],
            amount: (int) $data['data']['amount'],
            currency: (string) ($data['data']['currency'] ?? 'VND'),
            payload: $data,
            failureReason: isset($data['data']['reason']) ? (string) $data['data']['reason'] : null,
        );
    }

    public static function sign(string $timestamp, string $body, string $secret): string
    {
        return hash_hmac('sha256', $timestamp.'.'.$body, $secret);
    }

    private function secret(): string
    {
        $secret = (string) ($this->config['secret'] ?? '');

        if ($secret === '') {
            throw new InvalidWebhookException('Webhook secret is not configured.');
        }

        return $secret;
    }
}
