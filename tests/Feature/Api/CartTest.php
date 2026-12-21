<?php

namespace Tests\Feature\Api;

use App\Models\Coupon;
use App\Models\Product;
use App\Services\PricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    public function test_adding_the_same_product_twice_increases_the_quantity(): void
    {
        $product = Product::factory()->price(100_000)->stock(10)->create();
        $this->actingAsApi($this->customer());

        $this->postJson('/api/v1/cart/items', ['product_id' => $product->id, 'quantity' => 2])->assertOk();
        $this->postJson('/api/v1/cart/items', ['product_id' => $product->id, 'quantity' => 3])
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.quantity', 5)
            ->assertJsonPath('data.subtotal', 500_000);
    }

    public function test_it_rejects_more_than_the_available_stock(): void
    {
        $product = Product::factory()->stock(2)->create();
        $this->actingAsApi($this->customer());

        $this->postJson('/api/v1/cart/items', ['product_id' => $product->id, 'quantity' => 3])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantity');
    }

    public function test_it_rejects_inactive_products(): void
    {
        $product = Product::factory()->inactive()->create();
        $this->actingAsApi($this->customer());

        $this->postJson('/api/v1/cart/items', ['product_id' => $product->id])->assertUnprocessable();
    }

    public function test_update_and_remove_items(): void
    {
        $a = Product::factory()->price(100_000)->create();
        $b = Product::factory()->price(50_000)->create();
        $this->actingAsApi($this->customer());
        $this->postJson('/api/v1/cart/items', ['product_id' => $a->id]);
        $this->postJson('/api/v1/cart/items', ['product_id' => $b->id]);

        $this->patchJson("/api/v1/cart/items/{$a->id}", ['quantity' => 4])->assertJsonPath('data.subtotal', 450_000);
        $this->patchJson("/api/v1/cart/items/{$b->id}", ['quantity' => 0])->assertJsonCount(1, 'data.items');
        $this->deleteJson("/api/v1/cart/items/{$a->id}")->assertJsonCount(0, 'data.items')->assertJsonPath('data.total', 0);
    }

    public function test_carts_are_private_to_each_user(): void
    {
        $product = Product::factory()->create();
        $alice = $this->customer();
        $this->actingAsApi($alice)->postJson('/api/v1/cart/items', ['product_id' => $product->id]);

        $this->actingAsApi($this->customer())->getJson('/api/v1/cart')->assertJsonCount(0, 'data.items');
    }

    public function test_shipping_is_free_above_the_threshold(): void
    {
        $cheap = Product::factory()->price(200_000)->create();
        $this->actingAsApi($this->customer());

        $this->postJson('/api/v1/cart/items', ['product_id' => $cheap->id])
            ->assertJsonPath('data.shipping_fee', PricingService::SHIPPING_FEE)
            ->assertJsonPath('data.total', 200_000 + PricingService::SHIPPING_FEE);

        $this->patchJson("/api/v1/cart/items/{$cheap->id}", ['quantity' => 3])
            ->assertJsonPath('data.shipping_fee', 0)
            ->assertJsonPath('data.total', 600_000);
    }

    public function test_coupon_preview(): void
    {
        Coupon::factory()->percent(10)->create(['code' => 'WELCOME10']);
        $product = Product::factory()->price(1_000_000)->create();
        $this->actingAsApi($this->customer());
        $this->postJson('/api/v1/cart/items', ['product_id' => $product->id]);

        $this->getJson('/api/v1/cart?coupon_code=welcome10')
            ->assertOk()
            ->assertJsonPath('data.discount', 100_000)
            ->assertJsonPath('data.total', 900_000)
            ->assertJsonPath('data.coupon_code', 'WELCOME10');

        $this->getJson('/api/v1/cart?coupon_code=NOPE')->assertUnprocessable()->assertJsonValidationErrors('coupon_code');
    }
}
