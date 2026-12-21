<?php

namespace Tests\Feature\Api\Admin;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_validation(): void
    {
        $existing = Product::factory()->create(['sku' => 'DUP-001']);
        $this->actingAsApi($this->admin());

        $this->postJson('/api/v1/admin/products', [
            'category_id' => 999,
            'name' => 'Test',
            'sku' => 'dup-001',
            'price' => 500,
            'compare_at_price' => 100,
            'stock' => -1,
            'image_url' => 'not-a-url',
        ])->assertUnprocessable()->assertJsonValidationErrors(['category_id', 'sku', 'price', 'compare_at_price', 'stock', 'image_url']);

        $this->assertSame(1, Product::query()->count(), $existing->sku);
    }

    public function test_slug_is_generated_and_sku_normalised(): void
    {
        $this->actingAsApi($this->staff());

        $this->postJson('/api/v1/admin/products', [
            'category_id' => Category::factory()->create()->id,
            'name' => 'Tai nghe Không dây Pro',
            'sku' => ' tn-pro ',
            'price' => 1_200_000,
            'stock' => 3,
        ])->assertCreated()
            ->assertJsonPath('data.slug', 'tai-nghe-khong-day-pro')
            ->assertJsonPath('data.sku', 'TN-PRO');
    }

    public function test_admin_list_includes_inactive_and_low_stock_filters(): void
    {
        Product::factory()->inactive()->create();
        Product::factory()->stock(2)->create();
        Product::factory()->stock(50)->create();
        $this->actingAsApi($this->staff());

        $this->getJson('/api/v1/admin/products')->assertJsonPath('meta.total', 3);
        $this->getJson('/api/v1/admin/products?status=inactive')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/admin/products?status=low_stock')->assertJsonPath('meta.total', 1);
    }

    public function test_a_category_with_products_cannot_be_deleted(): void
    {
        $category = Category::factory()->create();
        Product::factory()->for($category)->create();
        $empty = Category::factory()->create();
        $this->actingAsApi($this->admin());

        $this->deleteJson("/api/v1/admin/categories/{$category->id}")->assertUnprocessable();
        $this->deleteJson("/api/v1/admin/categories/{$empty->id}")->assertNoContent();
    }

    public function test_coupon_management(): void
    {
        $this->actingAsApi($this->admin());

        $this->postJson('/api/v1/admin/coupons', ['code' => 'tet2027', 'type' => 'percent', 'value' => 150])
            ->assertUnprocessable()->assertJsonValidationErrors('value');

        $id = $this->postJson('/api/v1/admin/coupons', ['code' => 'tet2027', 'type' => 'percent', 'value' => 15, 'max_discount' => 300_000])
            ->assertCreated()
            ->assertJsonPath('data.code', 'TET2027')
            ->json('data.id');

        $this->patchJson("/api/v1/admin/coupons/{$id}", ['is_active' => false])->assertOk()->assertJsonPath('data.is_active', false);
        $this->postJson('/api/v1/admin/coupons', ['code' => 'TET2027', 'type' => 'fixed', 'value' => 10_000])
            ->assertUnprocessable()->assertJsonValidationErrors('code');
    }
}
