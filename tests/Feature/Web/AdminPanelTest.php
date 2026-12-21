<?php

namespace Tests\Feature\Web;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_customers_cannot_open_the_back_office(): void
    {
        $this->actingAs($this->customer())->get('/admin')->assertForbidden();
        $this->get('/admin')->assertForbidden();
    }

    public function test_staff_see_dashboard_products_and_orders(): void
    {
        Mail::fake();
        $order = $this->placeOrder($this->customer(), [[Product::factory()->create(['name' => 'Chuột không dây']), 1]]);

        $this->actingAs($this->staff());
        $this->get('/admin')->assertOk()->assertSee('Tổng quan');
        $this->get('/admin/products')->assertOk()->assertSee('Chuột không dây');
        $this->get('/admin/orders')->assertOk()->assertSee($order->code);
        $this->get("/admin/orders/{$order->code}")->assertOk()->assertSee('Cập nhật trạng thái');
    }

    public function test_staff_create_and_edit_products_through_the_form(): void
    {
        $category = Category::factory()->create();
        $this->actingAs($this->staff());

        $this->get('/admin/products/create')->assertOk();
        $this->post('/admin/products', [
            'category_id' => $category->id,
            'name' => 'Bàn phím cơ',
            'sku' => 'KB-001',
            'price' => 1_290_000,
            'stock' => 10,
            'is_active' => '1',
        ])->assertRedirect('/admin/products');

        $product = Product::query()->where('sku', 'KB-001')->firstOrFail();
        $this->get("/admin/products/{$product->id}/edit")->assertOk()->assertSee('Bàn phím cơ');
        $this->put("/admin/products/{$product->id}", ['price' => 1_190_000, 'is_active' => '0'])->assertRedirect('/admin/products');

        $this->assertSame(1_190_000, $product->fresh()->price);
        $this->assertFalse($product->fresh()->is_active);
    }

    public function test_order_status_can_be_updated_from_the_order_page(): void
    {
        Mail::fake();
        $order = $this->placeOrder($this->customer(), [[Product::factory()->create(), 1]]);

        $this->actingAs($this->staff())
            ->patch("/admin/orders/{$order->code}/status", ['status' => 'confirmed', 'note' => 'Đã gọi xác nhận'])
            ->assertRedirect("/admin/orders/{$order->code}");

        $this->assertSame('confirmed', $order->fresh()->status->value);
    }
}
