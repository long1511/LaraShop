<?php

namespace Tests\Feature\Payments;

use App\Enums\OrderStatus;
use App\Models\Payment;
use App\Models\Product;
use App\Services\OrderService;

class StartPaymentTest extends PaymentTestCase
{
    public function test_an_online_order_gets_a_checkout_link_for_its_total(): void
    {
        $order = $this->onlineOrder(price: 750_000);

        $this->startPayment($order)
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.amount', $order->total)
            ->assertJsonPath('data.currency', 'VND');

        $payment = Payment::query()->sole();
        $this->assertStringStartsWith('sbx_', $payment->provider_ref);
        $this->assertStringEndsWith($payment->provider_ref, $payment->checkout_url);
    }

    public function test_retrying_with_the_same_key_returns_the_same_payment(): void
    {
        $order = $this->onlineOrder();

        $first = $this->startPayment($order, 'retry-key-0001')->assertCreated();
        $second = $this->startPayment($order, 'retry-key-0001')->assertOk();

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertSame($first->json('data.checkout_url'), $second->json('data.checkout_url'));
        $this->assertSame(1, Payment::query()->count());
    }

    public function test_the_idempotency_key_is_required(): void
    {
        $order = $this->onlineOrder();

        $this->actingAsApi($this->owner($order))->postJson("/api/v1/orders/{$order->code}/payments")
            ->assertUnprocessable()->assertJsonValidationErrors('idempotency_key');
        $this->assertSame(0, Payment::query()->count());
    }

    public function test_cash_on_delivery_orders_cannot_be_paid_online(): void
    {
        $user = $this->customer();
        $order = $this->placeOrder($user, [[Product::factory()->create(), 1]]);

        $this->startPayment($order)->assertUnprocessable();
    }

    public function test_a_customer_cannot_pay_someone_elses_order(): void
    {
        $order = $this->onlineOrder();

        $this->actingAsApi($this->customer())
            ->withHeader('Idempotency-Key', 'someone-else-01')
            ->postJson("/api/v1/orders/{$order->code}/payments")
            ->assertForbidden();
    }

    public function test_a_cancelled_or_already_paid_order_cannot_start_a_new_payment(): void
    {
        $cancelled = $this->onlineOrder();
        app(OrderService::class)->cancelByCustomer($cancelled, $this->owner($cancelled));
        $this->startPayment($cancelled)->assertUnprocessable();

        $paid = $this->onlineOrder();
        $payment = $this->pendingPayment($paid);
        $this->succeed($payment)->assertOk();
        $this->startPayment($paid, 'second-attempt-01')->assertUnprocessable();
        $this->assertSame(OrderStatus::Pending, $paid->fresh()->status);
    }
}
