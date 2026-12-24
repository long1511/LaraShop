<?php

namespace Tests\Feature\Payments;

use App\Enums\OrderPaymentStatus;
use App\Enums\PaymentStatus;
use App\Models\PaymentEvent;
use App\Payments\Gateways\SandboxGateway;
use App\Services\OrderService;

class PaymentWebhookTest extends PaymentTestCase
{
    public function test_a_signed_success_webhook_marks_the_payment_and_order_paid(): void
    {
        $payment = $this->pendingPayment();

        $this->succeed($payment)->assertOk()->assertJsonPath('result', 'succeeded');

        $payment->refresh();
        $this->assertSame(PaymentStatus::Succeeded, $payment->status);
        $this->assertNotNull($payment->paid_at);
        $this->assertSame(OrderPaymentStatus::Paid, $payment->order()->first()->payment_status);
    }

    public function test_a_redelivered_event_is_applied_only_once(): void
    {
        $payment = $this->pendingPayment();

        $this->succeed($payment, eventId: 'evt_same_0001')->assertJsonPath('result', 'succeeded');
        $this->succeed($payment, eventId: 'evt_same_0001')->assertOk()->assertJsonPath('result', 'duplicate');

        $this->assertSame(1, PaymentEvent::query()->count());
    }

    public function test_a_new_event_for_an_already_paid_payment_changes_nothing(): void
    {
        $payment = $this->pendingPayment();
        $this->succeed($payment);

        $this->succeed($payment)->assertJsonPath('result', 'already_succeeded');
    }

    public function test_bad_signature_and_stale_timestamp_are_rejected(): void
    {
        $payment = $this->pendingPayment();
        $data = ['ref' => $payment->provider_ref, 'amount' => $payment->amount];

        $this->webhook('payment.succeeded', $data, secret: 'wrong-secret')->assertUnauthorized();
        $this->webhook('payment.succeeded', $data, timestamp: time() - 3600)->assertUnauthorized();

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertSame(0, PaymentEvent::query()->count());
    }

    public function test_a_tampered_body_fails_the_signature_check(): void
    {
        $payment = $this->pendingPayment();
        $ts = (string) time();
        $signed = json_encode(['id' => 'evt_t', 'type' => 'payment.succeeded', 'data' => ['ref' => $payment->provider_ref, 'amount' => 1]]);
        $sent = json_encode(['id' => 'evt_t', 'type' => 'payment.succeeded', 'data' => ['ref' => $payment->provider_ref, 'amount' => $payment->amount]]);

        $this->call('POST', '/api/v1/payments/webhooks/sandbox', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_SANDBOX_TIMESTAMP' => $ts,
            'HTTP_X_SANDBOX_SIGNATURE' => SandboxGateway::sign($ts, $signed, self::SECRET),
        ], $sent)->assertUnauthorized();
    }

    public function test_a_wrong_amount_does_not_mark_the_order_paid(): void
    {
        $payment = $this->pendingPayment();

        $this->succeed($payment, amount: $payment->amount - 1)->assertOk()->assertJsonPath('result', 'amount_mismatch');

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertSame(OrderPaymentStatus::Unpaid, $payment->order()->first()->payment_status);
        $this->assertDatabaseHas('payment_events', ['result' => 'amount_mismatch']);
    }

    public function test_a_late_failure_does_not_undo_a_success(): void
    {
        $payment = $this->pendingPayment();
        $this->succeed($payment);

        $this->webhook('payment.failed', ['ref' => $payment->provider_ref, 'amount' => $payment->amount])
            ->assertJsonPath('result', 'ignored_late_failure');

        $this->assertSame(PaymentStatus::Succeeded, $payment->fresh()->status);
    }

    public function test_a_failure_is_recorded_with_its_reason(): void
    {
        $payment = $this->pendingPayment();

        $this->webhook('payment.failed', ['ref' => $payment->provider_ref, 'amount' => $payment->amount, 'reason' => 'insufficient_funds'])
            ->assertJsonPath('result', 'failed');

        $this->assertSame(PaymentStatus::Failed, $payment->fresh()->status);
        $this->assertSame('insufficient_funds', $payment->fresh()->failure_reason);
    }

    public function test_money_for_a_cancelled_order_is_flagged_for_refund(): void
    {
        $order = $this->onlineOrder();
        $payment = $this->pendingPayment($order);
        app(OrderService::class)->cancelByCustomer($order, $this->owner($order));

        $this->succeed($payment)->assertJsonPath('result', 'paid_cancelled_order');
    }

    public function test_unknown_payment_and_unknown_provider(): void
    {
        $this->webhook('payment.succeeded', ['ref' => 'sbx_does_not_exist', 'amount' => 1])
            ->assertOk()->assertJsonPath('result', 'unknown_payment');

        $this->postJson('/api/v1/payments/webhooks/paypal', [])->assertNotFound();
    }
}
