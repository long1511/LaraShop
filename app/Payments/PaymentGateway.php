<?php

namespace App\Payments;

use App\Models\Payment;
use Illuminate\Http\Request;

/**
 * One adapter per payment provider (Strategy pattern). Services only talk to this interface,
 * so adding a provider means adding a class and a line in config/payments.php.
 */
interface PaymentGateway
{
    /** Opens a hosted checkout for the payment. */
    public function createCheckout(Payment $payment): CheckoutSession;

    /**
     * Asks the provider to refund part or all of a captured payment.
     * The idempotency key is forwarded so a retried call cannot refund twice.
     *
     * @return string the provider's refund reference
     */
    public function refund(Payment $payment, int $amount, string $idempotencyKey): string;

    /**
     * Verifies the signature and freshness of a webhook and maps it to our event shape.
     *
     * @throws InvalidWebhookException
     */
    public function parseWebhook(Request $request): WebhookEvent;
}
