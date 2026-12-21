<?php

namespace Tests\Feature\Web;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_lists_active_products_and_categories(): void
    {
        $category = Category::factory()->create(['name' => 'Điện thoại']);
        Product::factory()->for($category)->create(['name' => 'Galaxy S25']);
        Product::factory()->inactive()->create(['name' => 'Hidden phone']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Galaxy S25')
            ->assertSee('Điện thoại')
            ->assertDontSee('Hidden phone');
    }

    public function test_search_and_product_page(): void
    {
        $product = Product::factory()->create(['name' => 'AirPods Pro 2', 'slug' => 'airpods-pro-2']);
        Product::factory()->create(['name' => 'Galaxy Buds']);

        $this->get('/?q=airpods')->assertOk()->assertSee('AirPods Pro 2')->assertDontSee('Galaxy Buds');
        $this->get('/products/airpods-pro-2')->assertOk()->assertSee($product->sku);
        $this->get('/products/unknown')->assertNotFound();
    }

    public function test_guests_are_redirected_to_login_for_the_cart(): void
    {
        $this->get('/cart')->assertRedirect('/login');
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
    }

    public function test_register_login_and_logout(): void
    {
        $this->post('/register', [
            'name' => 'Lê Văn Cường',
            'email' => 'cuong@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect('/');
        $this->assertAuthenticated();

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();

        $this->post('/login', ['email' => 'cuong@example.com', 'password' => 'secret123'])->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_full_purchase_flow_in_the_browser(): void
    {
        Mail::fake();
        $user = $this->customer();
        $product = Product::factory()->price(450_000)->stock(5)->create();

        $this->actingAs($user)->post('/cart', ['product_id' => $product->id, 'quantity' => 2])->assertSessionHas('success');
        $this->get('/cart')->assertOk()->assertSee($product->name)->assertSee('900.000 ₫');
        $this->get('/checkout')->assertOk()->assertSee('Thông tin đặt hàng');

        $response = $this->post('/checkout', $this->checkoutPayload());

        $order = Order::query()->firstOrFail();
        $response->assertRedirect(route('orders.show', $order));
        $this->get(route('orders.show', $order))->assertOk()->assertSee($order->code)->assertSee('Chờ xác nhận');
        $this->get('/orders')->assertOk()->assertSee($order->code);
        $this->assertSame(3, $product->fresh()->stock);
    }

    public function test_checkout_with_an_empty_cart_redirects_back_to_the_cart(): void
    {
        $this->actingAs($this->customer())->get('/checkout')->assertRedirect('/cart');
    }

    public function test_business_errors_are_flashed_on_web_pages(): void
    {
        $product = Product::factory()->stock(1)->create();

        $this->actingAs($this->customer())
            ->from(route('shop.show', $product))
            ->post('/cart', ['product_id' => $product->id, 'quantity' => 2])
            ->assertRedirect(route('shop.show', $product))
            ->assertSessionHas('error');
    }
}
