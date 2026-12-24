<?php

namespace App\Services;

use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Models\Refund;
use App\Models\User;
use App\Payments\PaymentGatewayManager;
use App\Payments\WebhookEvent;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentService
{
    public function __construct(private readonly PaymentGatewayManager $gateways) {}

    /**
     * Starts paying an order online. Retrying with the same Idempotency-Key returns the
     * same payment instead of opening a second checkout.
     *
     * @return array{0: Payment, 1: bool} the payment and whether it was created by this call
     *
     * @throws BusinessRuleException
     */
    public function start(Order $order, string $idempotencyKey, ?string $provider = null): array
    {
        $provider ??= $this->gateways->default();
        $gateway = $this->gateways->gateway($provider);

        [$payment, $created] = DB::transaction(function () use ($order, $idempotencyKey, $provider) {
            /** @var Order $locked */
            $locked = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            $existing = $locked->payments()->where('idempotency_key', $idempotencyKey)->first();
            if ($existing !== null) {
                return [$existing, false];
            }

            if (! $locked->payment_method->isOnline()) {
                throw new BusinessRuleException('Đơn hàng này không chọn thanh toán online.');
            }
            if ($locked->status === OrderStatus::Cancelled) {
                throw new BusinessRuleException('Đơn hàng đã hủy, không thể thanh toán.');
            }
            if ($locked->payment_status !== OrderPaymentStatus::Unpaid) {
                throw new BusinessRuleException('Đơn hàng đã được thanh toán.');
            }

            $payment = $locked->payments()->create([
                'provider' => $provider,
                'idempotency_key' => $idempotencyKey,
                'amount' => $locked->total,
                'currency' => 'VND',
                'status' => PaymentStatus::Pending,
            ]);

            return [$payment, true];
        });

        // The network call to the gateway happens outside the transaction: no row lock is held
        // while waiting on a third party.
        if ($payment->checkout_url === null && $payment->status === PaymentStatus::Pending) {
            $session = $gateway->createCheckout($payment);
            $payment->update(['provider_ref' => $session->providerRef, 'checkout_url' => $session->redirectUrl]);
        }

        return [$payment, $created];
    }

    /**
     * Applies a verified webhook exactly once. Returns what happened, for the response and logs.
     */
    public function handleWebhook(string $provider, WebhookEvent $event): string
    {
        try {
            return DB::transaction(function () use ($provider, $event) {
                // The unique (provider, event_id) key turns a redelivery into a constraint error
                $log = PaymentEvent::query()->create([
                    'provider' => $provider,
                    'event_id' => $event->id,
                    'type' => $event->type,
                    'provider_ref' => $event->providerRef,
                    'payload' => $event->payload,
                ]);

                $result = $this->apply($provider, $event);
                $log->update(['result' => $result]);

                return $result;
            });
        } catch (UniqueConstraintViolationException) {
            return 'duplicate';
        }
    }

    private function apply(string $provider, WebhookEvent $event): string
    {
        /** @var Payment|null $payment */
        $payment = Payment::query()
            ->where('provider', $provider)
            ->where('provider_ref', $event->providerRef)
            ->lockForUpdate()
            ->first();

        if ($payment === null) {
            Log::warning('Webhook for unknown payment', ['provider' => $provider, 'ref' => $event->providerRef]);

            return 'unknown_payment';
        }

        return match ($event->type) {
            WebhookEvent::SUCCEEDED => $this->markSucceeded($payment, $event),
            WebhookEvent::FAILED => $this->markFailed($payment, $event),
            default => 'ignored_type',
        };
    }

    private function markSucceeded(Payment $payment, WebhookEvent $event): string
    {
        if ($payment->status === PaymentStatus::Succeeded) {
            return 'already_succeeded';
        }

        // Never trust that the amount captured is the amount we asked for
        if ($event->amount !== $payment->amount || $event->currency !== $payment->currency) {
            Log::error('Payment amount mismatch', [
                'payment_id' => $payment->id, 'expected' => $payment->amount, 'received' => $event->amount,
            ]);

            return 'amount_mismatch';
        }

        $payment->update(['status' => PaymentStatus::Succeeded, 'paid_at' => now(), 'failure_reason' => null]);

        /** @var Order $order */
        $order = Order::query()->whereKey($payment->order_id)->lockForUpdate()->firstOrFail();
        $order->update(['payment_status' => OrderPaymentStatus::Paid]);

        if ($order->status === OrderStatus::Cancelled) {
            // Money arrived for an order that was cancelled meanwhile: flag it for a refund
            Log::warning('Payment captured for a cancelled order', ['order' => $order->code]);

            return 'paid_cancelled_order';
        }

        return 'succeeded';
    }

    private function markFailed(Payment $payment, WebhookEvent $event): string
    {
        // Webhooks can arrive out of order: a late "failed" must not undo a success
        if ($payment->status !== PaymentStatus::Pending) {
            return 'ignored_late_failure';
        }

        $payment->update(['status' => PaymentStatus::Failed, 'failure_reason' => $event->failureReason]);

        return 'failed';
    }

    /**
     * Refunds part or all of a captured payment. The same Idempotency-Key returns the
     * first refund instead of refunding again.
     *
     * @return array{0: Refund, 1: bool}
     *
     * @throws BusinessRuleException
     */
    public function refund(Payment $payment, int $amount, string $reason, string $idempotencyKey, User $actor): array
    {
        return DB::transaction(function () use ($payment, $amount, $reason, $idempotencyKey, $actor) {
            /** @var Payment $locked */
            $locked = Payment::query()->whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

            $existing = $locked->refunds()->where('idempotency_key', $idempotencyKey)->first();
            if ($existing !== null) {
                return [$existing, false];
            }

            if ($locked->status !== PaymentStatus::Succeeded) {
                throw new BusinessRuleException('Chỉ hoàn tiền được giao dịch đã thanh toán thành công.');
            }
            if ($amount > $locked->refundableAmount()) {
                throw new BusinessRuleException(
                    "Số tiền hoàn vượt quá số còn có thể hoàn ({$locked->refundableAmount()}).",
                    ['amount' => ['Số tiền hoàn không hợp lệ.']],
                );
            }

            // Called while the payment row is locked, so two admins cannot both refund the
            // last remaining amount; the key makes a retry safe on the provider side too.
            $providerRef = $this->gateways->gateway($locked->provider)->refund($locked, $amount, $idempotencyKey);

            $refund = $locked->refunds()->create([
                'amount' => $amount,
                'reason' => $reason,
                'idempotency_key' => $idempotencyKey,
                'provider_ref' => $providerRef,
                'created_by' => $actor->id,
            ]);

            $locked->increment('refunded_amount', $amount);

            Order::query()->whereKey($locked->order_id)->update([
                'payment_status' => $locked->refunded_amount >= $locked->amount
                    ? OrderPaymentStatus::Refunded->value
                    : OrderPaymentStatus::PartiallyRefunded->value,
            ]);

            return [$refund, true];
        });
    }
}
