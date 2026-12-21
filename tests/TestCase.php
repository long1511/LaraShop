<?php

namespace Tests;

use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Sanctum\Sanctum;

abstract class TestCase extends BaseTestCase
{
    protected function customer(array $attributes = []): User
    {
        return User::factory()->create($attributes);
    }

    protected function staff(): User
    {
        return User::factory()->staff()->create();
    }

    protected function admin(): User
    {
        return User::factory()->admin()->create();
    }

    /** Authenticate API requests as this user (Sanctum token guard). */
    protected function actingAsApi(User $user): static
    {
        Sanctum::actingAs($user);

        return $this;
    }

    /** @return array<string, string> */
    protected function checkoutPayload(array $overrides = []): array
    {
        return array_merge([
            'shipping_name' => 'Nguyễn Văn An',
            'shipping_phone' => '0912345678',
            'shipping_address' => '1 Lê Văn Hưu, Hai Bà Trưng, Hà Nội',
            'payment_method' => PaymentMethod::CashOnDelivery->value,
        ], $overrides);
    }

    /**
     * Place a real order through the services (cart + checkout).
     *
     * @param  array<int, array{0: Product, 1: int}>  $lines  [[product, quantity], ...]
     */
    protected function placeOrder(User $user, array $lines, array $data = []): Order
    {
        $cart = app(CartService::class);
        foreach ($lines as [$product, $quantity]) {
            $cart->add($user, $product, $quantity);
        }

        return app(CheckoutService::class)->placeOrder($user, $this->checkoutPayload($data));
    }
}
