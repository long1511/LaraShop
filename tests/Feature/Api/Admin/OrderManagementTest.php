<?php

namespace Tests\Feature\Api\Admin;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrderManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    public function test_an_order_moves_through_its_lifecycle_with_an_audit_trail(): void
    {
        $order = $this->placeOrder($this->customer(), [[Product::factory()->create(), 1]]);
        $staff = $this->staff();
        $this->actingAsApi($staff);

        foreach (['confirmed', 'shipping', 'completed'] as $status) {
            $this->patchJson("/api/v1/admin/orders/{$order->code}/status", ['status' => $status, 'note' => "to {$status}"])
                ->assertOk()
                ->assertJsonPath('data.status', $status);
        }

        $this->assertNotNull($order->fresh()->completed_at);
        $this->assertSame(4, $order->statusLogs()->count());
        $this->assertDatabaseHas('order_status_logs', ['order_id' => $order->id, 'to_status' => 'shipping', 'changed_by' => $staff->id]);
    }

    public function test_invalid_transitions_are_rejected(): void
    {
        $order = $this->placeOrder($this->customer(), [[Product::factory()->create(), 1]]);
        $this->actingAsApi($this->staff());

        $this->patchJson("/api/v1/admin/orders/{$order->code}/status", ['status' => 'completed'])->assertUnprocessable();
        $this->patchJson("/api/v1/admin/orders/{$order->code}/status", ['status' => 'cancelled'])->assertOk();
        $this->patchJson("/api/v1/admin/orders/{$order->code}/status", ['status' => 'confirmed'])->assertUnprocessable();
        $this->patchJson("/api/v1/admin/orders/{$order->code}/status", ['status' => 'teleported'])->assertJsonValidationErrors('status');
    }

    public function test_cancelling_a_confirmed_order_restores_stock(): void
    {
        $product = Product::factory()->stock(5)->create();
        $order = $this->placeOrder($this->customer(), [[$product, 2]]);
        $this->actingAsApi($this->staff());

        $this->patchJson("/api/v1/admin/orders/{$order->code}/status", ['status' => 'confirmed']);
        $this->patchJson("/api/v1/admin/orders/{$order->code}/status", ['status' => 'cancelled'])->assertOk();

        $this->assertSame(5, $product->fresh()->stock);
    }

    public function test_orders_can_be_filtered_and_searched(): void
    {
        $customer = $this->customer();
        $first = $this->placeOrder($customer, [[Product::factory()->create(), 1]], ['shipping_phone' => '0901111111']);
        $second = $this->placeOrder($customer, [[Product::factory()->create(), 1]], ['shipping_phone' => '0902222222']);
        $this->actingAsApi($this->admin());
        $this->patchJson("/api/v1/admin/orders/{$second->code}/status", ['status' => 'confirmed']);

        $this->getJson('/api/v1/admin/orders?status=pending')->assertJsonCount(1, 'data')->assertJsonPath('data.0.code', $first->code);
        $this->getJson('/api/v1/admin/orders?q=0902222222')->assertJsonCount(1, 'data')->assertJsonPath('data.0.code', $second->code);
        $this->getJson('/api/v1/admin/orders')->assertJsonCount(2, 'data')->assertJsonPath('data.0.customer.id', $customer->id);
    }
}
