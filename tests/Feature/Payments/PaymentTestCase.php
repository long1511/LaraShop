<?php

namespace Tests\Feature\Payments;

use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Payments\Gateways\SandboxGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

abstract class PaymentTestCase extends TestCase
{
    use RefreshDatabase;

    protected const SECRET = 'test-webhook-secret';

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        config(['payments.gateways.sandbox.secret' => self::SECRET]);
    }

    protected function onlineOrder(?User $user = null, int $price = 500_000): Order
    {
        $user ??= $this->customer();
        $product = Product::factory()->price($price)->stock(10)->create();

        return $this->placeOrder($user, [[$product, 1]], ['payment_method' => PaymentMethod::Online->value]);
    }

    protected function startPayment(Order $order, ?string $key = null): TestResponse
    {
        return $this->actingAsApi($this->owner($order))
            ->withHeader('Idempotency-Key', $key ?? Str::random(24))
            ->postJson("/api/v1/orders/{$order->code}/payments");
    }

    /** Loaded explicitly: lazy loading is disabled in tests to catch N+1 queries. */
    protected function owner(Order $order): User
    {
        return User::query()->findOrFail($order->user_id);
    }

    protected function pendingPayment(?Order $order = null): Payment
    {
        $order ??= $this->onlineOrder();
        $this->startPayment($order)->assertCreated();

        return Payment::query()->where('order_id', $order->id)->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function webhook(string $type, array $data, ?string $eventId = null, ?int $timestamp = null, ?string $secret = null): TestResponse
    {
        $body = json_encode([
            'id' => $eventId ?? 'evt_'.Str::random(16),
            'type' => $type,
            'data' => $data + ['currency' => 'VND'],
        ], JSON_THROW_ON_ERROR);
        $ts = (string) ($timestamp ?? time());

        return $this->call('POST', '/api/v1/payments/webhooks/sandbox', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_SANDBOX_TIMESTAMP' => $ts,
            'HTTP_X_SANDBOX_SIGNATURE' => SandboxGateway::sign($ts, $body, $secret ?? self::SECRET),
        ], $body);
    }

    protected function succeed(Payment $payment, ?int $amount = null, ?string $eventId = null): TestResponse
    {
        return $this->webhook('payment.succeeded', [
            'ref' => $payment->provider_ref, 'amount' => $amount ?? $payment->amount,
        ], $eventId);
    }
}
