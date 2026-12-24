<?php

namespace Tests\Feature\Payments;

use App\Enums\OrderPaymentStatus;
use App\Models\Payment;
use App\Models\Refund;
use Illuminate\Testing\TestResponse;

class RefundTest extends PaymentTestCase
{
    private function paidPayment(int $price = 1_000_000): Payment
    {
        $payment = $this->pendingPayment($this->onlineOrder(price: $price));
        $this->succeed($payment)->assertJsonPath('result', 'succeeded');

        return $payment->fresh();
    }

    private function refund(Payment $payment, int $amount, string $key): TestResponse
    {
        return $this->actingAsApi($this->admin())
            ->withHeader('Idempotency-Key', $key)
            ->postJson("/api/v1/admin/payments/{$payment->id}/refunds", ['amount' => $amount, 'reason' => 'Khách trả hàng']);
    }

    public function test_partial_then_full_refund_updates_the_order(): void
    {
        $payment = $this->paidPayment();

        $this->refund($payment, 300_000, 'refund-key-001')->assertCreated()->assertJsonPath('data.amount', 300_000);
        $this->assertSame(OrderPaymentStatus::PartiallyRefunded, $payment->order()->first()->payment_status);

        $this->refund($payment, $payment->amount - 300_000, 'refund-key-002')->assertCreated();
        $this->assertSame($payment->amount, $payment->fresh()->refunded_amount);
        $this->assertSame(OrderPaymentStatus::Refunded, $payment->order()->first()->payment_status);
    }

    public function test_cannot_refund_more_than_was_paid(): void
    {
        $payment = $this->paidPayment();

        $this->refund($payment, $payment->amount + 1, 'refund-key-big')->assertUnprocessable();
        $this->refund($payment, $payment->amount, 'refund-key-all')->assertCreated();
        $this->refund($payment, 1, 'refund-key-one')->assertUnprocessable();

        $this->assertSame($payment->amount, $payment->fresh()->refunded_amount);
    }

    public function test_a_retried_refund_does_not_refund_twice(): void
    {
        $payment = $this->paidPayment();

        $first = $this->refund($payment, 200_000, 'refund-retry-01')->assertCreated();
        $second = $this->refund($payment, 200_000, 'refund-retry-01')->assertOk();

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertSame(1, Refund::query()->count());
        $this->assertSame(200_000, $payment->fresh()->refunded_amount);
    }

    public function test_an_unpaid_payment_cannot_be_refunded(): void
    {
        $payment = $this->pendingPayment();

        $this->refund($payment, 1, 'refund-unpaid-1')->assertUnprocessable();
    }

    public function test_only_admins_can_refund(): void
    {
        $payment = $this->paidPayment();

        $this->actingAsApi($this->staff())
            ->withHeader('Idempotency-Key', 'refund-staff-01')
            ->postJson("/api/v1/admin/payments/{$payment->id}/refunds", ['amount' => 1, 'reason' => 'x'])
            ->assertForbidden();
        $this->actingAsApi($this->owner($payment->order()->firstOrFail()))
            ->withHeader('Idempotency-Key', 'refund-cust-001')
            ->postJson("/api/v1/admin/payments/{$payment->id}/refunds", ['amount' => 1, 'reason' => 'x'])
            ->assertForbidden();

        $this->assertSame(0, Refund::query()->count());
    }
}
