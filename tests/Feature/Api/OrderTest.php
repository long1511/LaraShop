<?php

namespace Tests\Feature\Api;

use App\Models\Coupon;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    public function test_customers_only_see_their_own_orders(): void
    {
        $alice = $this->customer();
        $bob = $this->customer();
        $this->placeOrder($alice, [[Product::factory()->create(), 1]]);
        $this->placeOrder($alice, [[Product::factory()->create(), 1]]);
        $bobsOrder = $this->placeOrder($bob, [[Product::factory()->create(), 1]]);

        $this->actingAsApi($alice)->getJson('/api/v1/orders')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonMissing(['code' => $bobsOrder->code]);

        $this->getJson("/api/v1/orders/{$bobsOrder->code}")->assertForbidden();
    }

    public function test_staff_can_view_any_order(): void
    {
        $order = $this->placeOrder($this->customer(), [[Product::factory()->create(), 1]]);

        $this->actingAsApi($this->staff())->getJson("/api/v1/orders/{$order->code}")->assertOk();
    }

    public function test_unknown_order_codes_return_404(): void
    {
        $this->actingAsApi($this->customer())->getJson('/api/v1/orders/LS000000-NOPE00')->assertNotFound();
    }

    public function test_a_customer_can_cancel_a_pending_order_and_stock_and_coupon_are_restored(): void
    {
        $user = $this->customer();
        $product = Product::factory()->stock(10)->create();
        $coupon = Coupon::factory()->create(['code' => 'TEN']);
        $order = $this->placeOrder($user, [[$product, 3]], ['coupon_code' => 'TEN']);
        $this->assertSame(7, $product->fresh()->stock);
        $this->assertSame(1, $coupon->fresh()->used_count);

        $this->actingAsApi($user)->postJson("/api/v1/orders/{$order->code}/cancel", ['reason' => 'Đặt nhầm'])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.history.1.note', 'Đặt nhầm');

        $this->assertSame(10, $product->fresh()->stock);
        $this->assertSame(0, $product->fresh()->sold_count);
        $this->assertSame(0, $coupon->fresh()->used_count);
        $this->assertNotNull($order->fresh()->cancelled_at);
    }

    public function test_a_customer_cannot_cancel_an_order_the_shop_already_confirmed(): void
    {
        $user = $this->customer();
        $order = $this->placeOrder($user, [[Product::factory()->create(), 1]]);
        $this->actingAsApi($this->staff())->patchJson("/api/v1/admin/orders/{$order->code}/status", ['status' => 'confirmed'])->assertOk();

        $this->actingAsApi($user)->postJson("/api/v1/orders/{$order->code}/cancel")->assertUnprocessable();
    }

    public function test_a_customer_cannot_cancel_someone_elses_order(): void
    {
        $order = $this->placeOrder($this->customer(), [[Product::factory()->create(), 1]]);

        $this->actingAsApi($this->customer())->postJson("/api/v1/orders/{$order->code}/cancel")->assertForbidden();
    }
}
