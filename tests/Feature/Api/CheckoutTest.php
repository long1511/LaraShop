<?php

namespace Tests\Feature\Api;

use App\Enums\OrderStatus;
use App\Mail\OrderConfirmationMail;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Services\PricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    public function test_checkout_creates_the_order_updates_stock_and_clears_the_cart(): void
    {
        $user = $this->customer();
        $phone = Product::factory()->price(300_000)->stock(10)->create();
        $case = Product::factory()->price(50_000)->stock(5)->create();
        $this->actingAsApi($user);
        $this->postJson('/api/v1/cart/items', ['product_id' => $phone->id, 'quantity' => 2]);
        $this->postJson('/api/v1/cart/items', ['product_id' => $case->id, 'quantity' => 1]);

        $response = $this->postJson('/api/v1/orders', $this->checkoutPayload(['note' => 'Giao giờ hành chính']));

        $response->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.subtotal', 650_000)
            ->assertJsonPath('data.shipping_fee', 0)
            ->assertJsonPath('data.total', 650_000)
            ->assertJsonCount(2, 'data.items');

        $this->assertMatchesRegularExpression('/^LS\d{6}-[A-Z0-9]{6}$/', $response->json('data.code'));
        $this->assertSame(8, $phone->fresh()->stock);
        $this->assertSame(2, $phone->fresh()->sold_count);
        $this->assertSame(4, $case->fresh()->stock);
        $this->assertSame(0, $user->cartItems()->count());

        $order = Order::query()->firstOrFail();
        $this->assertSame($user->id, $order->user_id);
        $this->assertDatabaseHas('order_status_logs', ['order_id' => $order->id, 'to_status' => 'pending']);
        Mail::assertSent(OrderConfirmationMail::class, fn ($mail) => $mail->hasTo($user->email));
    }

    public function test_order_items_keep_the_price_paid_even_if_the_product_changes_later(): void
    {
        $user = $this->customer();
        $product = Product::factory()->price(1_000_000)->create(['name' => 'Old name']);
        $order = $this->placeOrder($user, [[$product, 1]]);

        $product->update(['price' => 1_500_000, 'name' => 'New name']);

        $this->actingAsApi($user)->getJson("/api/v1/orders/{$order->code}")
            ->assertJsonPath('data.items.0.unit_price', 1_000_000)
            ->assertJsonPath('data.items.0.product_name', 'Old name');
    }

    public function test_checkout_fails_and_saves_nothing_when_stock_ran_out_after_adding_to_cart(): void
    {
        $user = $this->customer();
        $product = Product::factory()->stock(5)->create();
        $this->actingAsApi($user)->postJson('/api/v1/cart/items', ['product_id' => $product->id, 'quantity' => 4]);

        // Someone else bought most of the stock in the meantime
        $product->update(['stock' => 2]);

        $this->postJson('/api/v1/orders', $this->checkoutPayload())->assertUnprocessable()->assertJsonValidationErrors('cart');

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(2, $product->fresh()->stock);
        $this->assertSame(1, $user->cartItems()->count(), 'the cart is kept so the customer can fix it');
    }

    public function test_checkout_fails_if_a_product_was_deactivated(): void
    {
        $user = $this->customer();
        $product = Product::factory()->create();
        $this->actingAsApi($user)->postJson('/api/v1/cart/items', ['product_id' => $product->id]);
        $product->update(['is_active' => false]);

        $this->postJson('/api/v1/orders', $this->checkoutPayload())->assertUnprocessable();
        $this->assertSame(0, Order::query()->count());
    }

    public function test_an_empty_cart_cannot_be_checked_out(): void
    {
        $this->actingAsApi($this->customer())
            ->postJson('/api/v1/orders', $this->checkoutPayload())
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Giỏ hàng đang trống.');
    }

    public function test_shipping_data_is_validated(): void
    {
        $this->actingAsApi($this->customer())
            ->postJson('/api/v1/orders', ['shipping_phone' => '12345', 'payment_method' => 'bitcoin'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['shipping_name', 'shipping_phone', 'shipping_address', 'payment_method']);
    }

    public function test_a_shipping_fee_applies_below_the_free_shipping_threshold(): void
    {
        $order = $this->placeOrder($this->customer(), [[Product::factory()->price(200_000)->create(), 1]]);

        $this->assertSame(PricingService::SHIPPING_FEE, $order->shipping_fee);
        $this->assertSame(200_000 + PricingService::SHIPPING_FEE, $order->total);
    }

    public function test_a_percentage_coupon_is_applied_capped_and_counted(): void
    {
        $coupon = Coupon::factory()->percent(20, maxDiscount: 150_000)->create(['code' => 'SALE20']);
        $order = $this->placeOrder($this->customer(), [[Product::factory()->price(1_000_000)->create(), 1]], ['coupon_code' => 'sale20']);

        $this->assertSame(150_000, $order->discount_total, '20% of 1,000,000 is capped at 150,000');
        $this->assertSame(850_000, $order->total);
        $this->assertSame('SALE20', $order->coupon_code);
        $this->assertSame(1, $coupon->fresh()->used_count);
    }

    public function test_a_fixed_coupon_with_a_minimum_order_value(): void
    {
        Coupon::factory()->fixed(50_000)->create(['code' => 'GIAM50K', 'min_order_total' => 500_000]);
        $user = $this->customer();
        $product = Product::factory()->price(300_000)->create();
        $this->actingAsApi($user)->postJson('/api/v1/cart/items', ['product_id' => $product->id]);

        $this->postJson('/api/v1/orders', $this->checkoutPayload(['coupon_code' => 'GIAM50K']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('coupon_code');

        $this->patchJson("/api/v1/cart/items/{$product->id}", ['quantity' => 2]);
        $this->postJson('/api/v1/orders', $this->checkoutPayload(['coupon_code' => 'GIAM50K']))
            ->assertCreated()
            ->assertJsonPath('data.discount_total', 50_000)
            ->assertJsonPath('data.total', 550_000);
    }

    public function test_expired_inactive_or_exhausted_coupons_are_rejected(): void
    {
        Coupon::factory()->create(['code' => 'EXPIRED', 'expires_at' => now()->subDay()]);
        Coupon::factory()->create(['code' => 'OFF', 'is_active' => false]);
        $exhausted = Coupon::factory()->create(['code' => 'LAST', 'usage_limit' => 1]);
        $exhausted->forceFill(['used_count' => 1])->save();

        $user = $this->customer();
        $product = Product::factory()->create();
        $this->actingAsApi($user)->postJson('/api/v1/cart/items', ['product_id' => $product->id]);

        foreach (['EXPIRED', 'OFF', 'LAST', 'UNKNOWN'] as $code) {
            $this->postJson('/api/v1/orders', $this->checkoutPayload(['coupon_code' => $code]))
                ->assertUnprocessable()
                ->assertJsonValidationErrors('coupon_code');
        }

        $this->assertSame(0, Order::query()->count());
    }

    public function test_the_new_order_is_pending(): void
    {
        $order = $this->placeOrder($this->customer(), [[Product::factory()->create(), 1]]);

        $this->assertSame(OrderStatus::Pending, $order->status);
    }
}
