<?php

namespace Tests\Feature\Api\Admin;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_aggregates_revenue_status_top_products_and_low_stock(): void
    {
        Mail::fake();
        $bestSeller = Product::factory()->price(600_000)->stock(20)->create(['name' => 'Best seller']);
        $other = Product::factory()->price(100_000)->stock(4)->create(['name' => 'Other']);
        $customer = $this->customer();

        $this->placeOrder($customer, [[$bestSeller, 2]]);                 // 1,200,000 (free shipping)
        $this->placeOrder($customer, [[$bestSeller, 1], [$other, 1]]);    //   700,000
        $cancelled = $this->placeOrder($customer, [[$other, 1]]);        // 130,000, then cancelled
        $this->actingAsApi($this->admin());
        $this->patchJson("/api/v1/admin/orders/{$cancelled->code}/status", ['status' => 'cancelled'])->assertOk();

        $this->getJson('/api/v1/admin/dashboard?days=7')
            ->assertOk()
            ->assertJsonPath('data.revenue', 1_900_000)
            ->assertJsonPath('data.orders', 3)
            ->assertJsonPath('data.average_order_value', 950_000)
            ->assertJsonPath('data.orders_by_status.pending', 2)
            ->assertJsonPath('data.orders_by_status.cancelled', 1)
            ->assertJsonPath('data.top_products.0.name', 'Best seller')
            ->assertJsonPath('data.top_products.0.quantity', 3)
            ->assertJsonPath('data.low_stock.0.name', 'Other')
            ->assertJsonCount(1, 'data.revenue_by_day');
    }

    public function test_period_parameter_is_validated(): void
    {
        $this->actingAsApi($this->admin())->getJson('/api/v1/admin/dashboard?days=5')->assertUnprocessable();
    }
}
