<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_lists_only_active_products_with_pagination(): void
    {
        Product::factory()->count(15)->create();
        Product::factory()->inactive()->create(['name' => 'Hidden product']);

        $this->getJson('/api/v1/products?per_page=10')
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.total', 15)
            ->assertJsonStructure(['data' => [['id', 'name', 'slug', 'price', 'stock', 'in_stock', 'category']], 'links', 'meta'])
            ->assertJsonMissing(['name' => 'Hidden product']);
    }

    public function test_it_filters_by_category_price_and_keyword(): void
    {
        $phones = Category::factory()->create(['slug' => 'dien-thoai']);
        $laptops = Category::factory()->create(['slug' => 'laptop']);
        Product::factory()->for($phones)->price(5_000_000)->create(['name' => 'Galaxy A55']);
        Product::factory()->for($phones)->price(25_000_000)->create(['name' => 'iPhone 16 Pro']);
        Product::factory()->for($laptops)->price(20_000_000)->create(['name' => 'MacBook Air']);

        $this->getJson('/api/v1/products?category=dien-thoai')->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/products?category=dien-thoai&max_price=10000000')
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Galaxy A55');
        $this->getJson('/api/v1/products?q=macbook')->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'MacBook Air');
    }

    public function test_it_can_hide_out_of_stock_products(): void
    {
        Product::factory()->stock(0)->create();
        Product::factory()->stock(5)->create();

        $this->getJson('/api/v1/products?in_stock=1')->assertJsonCount(1, 'data');
    }

    public function test_it_sorts_by_price(): void
    {
        Product::factory()->price(300_000)->create();
        Product::factory()->price(100_000)->create();
        Product::factory()->price(200_000)->create();

        $asc = $this->getJson('/api/v1/products?sort=price_asc')->json('data.*.price');
        $desc = $this->getJson('/api/v1/products?sort=price_desc')->json('data.*.price');

        $this->assertSame([100_000, 200_000, 300_000], $asc);
        $this->assertSame([300_000, 200_000, 100_000], $desc);
    }

    public function test_invalid_query_parameters_are_rejected(): void
    {
        $this->getJson('/api/v1/products?sort=random&per_page=500')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['sort', 'per_page']);
    }

    public function test_product_detail_by_slug(): void
    {
        $product = Product::factory()->create(['slug' => 'airpods-pro-2', 'price' => 5_490_000, 'compare_at_price' => 6_190_000]);

        $this->getJson('/api/v1/products/airpods-pro-2')
            ->assertOk()
            ->assertJsonPath('data.id', $product->id)
            ->assertJsonPath('data.discount_percent', 11)
            ->assertJsonPath('data.category.id', $product->category_id);
    }

    public function test_inactive_or_unknown_products_return_404_without_leaking_internals(): void
    {
        Product::factory()->inactive()->create(['slug' => 'old-phone']);

        $this->getJson('/api/v1/products/old-phone')->assertNotFound()->assertJsonPath('message', 'Không tìm thấy tài nguyên.');
        $this->getJson('/api/v1/products/does-not-exist')->assertNotFound();
    }

    /**
     * Regression: models cached in a serialising store came back as __PHP_Incomplete_Class
     * (HTTP 500 in production, found by the Docker smoke test). Tests normally use the
     * in-memory "array" store, which never serialises, so this one forces the file store.
     */
    public function test_categories_survive_a_serialising_cache_store(): void
    {
        config(['cache.default' => 'file']);
        Cache::store('file')->forget(Category::CACHE_KEY);
        Product::factory()->for(Category::factory()->create(['name' => 'Laptop']))->create();

        $this->getJson('/api/v1/categories')->assertOk();
        $this->getJson('/api/v1/categories')->assertOk()->assertJsonPath('data.0.name', 'Laptop')->assertJsonPath('data.0.products_count', 1);
        $this->get('/')->assertOk()->assertSee('Laptop');

        Cache::store('file')->forget(Category::CACHE_KEY);
    }

    public function test_categories_are_cached_and_the_cache_is_invalidated_on_change(): void
    {
        $category = Category::factory()->create(['name' => 'Âm thanh']);
        Product::factory()->for($category)->count(2)->create();

        $this->getJson('/api/v1/categories')->assertJsonPath('data.0.products_count', 2);

        $category->update(['name' => 'Âm thanh & Loa']);

        $this->getJson('/api/v1/categories')->assertJsonPath('data.0.name', 'Âm thanh & Loa');
    }
}
