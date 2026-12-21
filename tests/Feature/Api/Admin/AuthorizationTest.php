<?php

namespace Tests\Feature\Api\Admin;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_get_401_and_customers_get_403_on_the_back_office(): void
    {
        $this->getJson('/api/v1/admin/dashboard')->assertUnauthorized();

        $this->actingAsApi($this->customer());
        foreach (['/api/v1/admin/dashboard', '/api/v1/admin/products', '/api/v1/admin/orders', '/api/v1/admin/coupons', '/api/v1/admin/users'] as $url) {
            $this->getJson($url)->assertForbidden();
        }
    }

    public function test_staff_can_manage_products_but_only_admins_can_delete_them(): void
    {
        $category = Category::factory()->create();
        $this->actingAsApi($this->staff());

        $id = $this->postJson('/api/v1/admin/products', [
            'category_id' => $category->id,
            'name' => 'Loa Bluetooth Mini',
            'sku' => 'spk-001',
            'price' => 490_000,
            'stock' => 20,
        ])->assertCreated()->json('data.id');

        $this->patchJson("/api/v1/admin/products/{$id}", ['stock' => 15])->assertOk()->assertJsonPath('data.stock', 15);
        $this->deleteJson("/api/v1/admin/products/{$id}")->assertForbidden();

        $this->actingAsApi($this->admin());
        $this->deleteJson("/api/v1/admin/products/{$id}")->assertNoContent();
        $this->assertDatabaseMissing('products', ['id' => $id]);
    }

    public function test_only_admins_manage_users_and_roles(): void
    {
        $customer = $this->customer();

        $this->actingAsApi($this->staff())->getJson('/api/v1/admin/users')->assertForbidden();

        $admin = $this->admin();
        $this->actingAsApi($admin);
        $this->getJson('/api/v1/admin/users')->assertOk();
        $this->patchJson("/api/v1/admin/users/{$customer->id}/role", ['role' => 'staff'])->assertOk()->assertJsonPath('data.role', 'staff');
        $this->patchJson("/api/v1/admin/users/{$admin->id}/role", ['role' => 'customer'])->assertUnprocessable();
    }

    public function test_deleting_a_product_keeps_order_history(): void
    {
        $product = Product::factory()->create(['name' => 'Discontinued']);
        $order = $this->placeOrder($this->customer(), [[$product, 1]]);

        $this->actingAsApi($this->admin())->deleteJson("/api/v1/admin/products/{$product->id}")->assertNoContent();

        $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'product_id' => null, 'product_name' => 'Discontinued']);
    }
}
