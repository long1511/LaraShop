<?php

namespace Database\Seeders;

use App\Enums\CouponType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\OrderService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Demo data. Accounts (password: password123):
     *   admin@larashop.test (admin), staff@larashop.test (staff), customer@larashop.test (customer)
     */
    public function run(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Quản trị viên', 'email' => 'admin@larashop.test', 'password' => 'password123']);
        User::factory()->staff()->create(['name' => 'Nhân viên kho', 'email' => 'staff@larashop.test', 'password' => 'password123']);
        $customer = User::factory()->create(['name' => 'Nguyễn Văn An', 'email' => 'customer@larashop.test', 'phone' => '0912345678', 'password' => 'password123']);
        $others = User::factory(8)->create();

        $catalog = [
            'Điện thoại' => [
                ['iPhone 16 128GB', 22_990_000, 24_990_000], ['Samsung Galaxy S25', 19_990_000, null], ['Xiaomi 15', 14_490_000, 15_990_000],
                ['OPPO Reno 13', 11_990_000, null], ['Google Pixel 9', 17_500_000, 19_000_000], ['Vivo V40', 9_990_000, null],
            ],
            'Laptop' => [
                ['MacBook Air M4 13 inch', 26_990_000, 28_990_000], ['Dell XPS 13', 32_490_000, null], ['ASUS Zenbook 14 OLED', 21_990_000, 23_490_000],
                ['Lenovo ThinkPad E14', 18_990_000, null], ['HP Pavilion 15', 15_490_000, 16_990_000],
            ],
            'Âm thanh' => [
                ['AirPods Pro 2', 5_490_000, 6_190_000], ['Sony WH-1000XM5', 7_490_000, 8_490_000], ['JBL Flip 6', 2_690_000, null],
                ['Marshall Emberton II', 3_990_000, null], ['Samsung Galaxy Buds 3', 3_490_000, 3_990_000],
            ],
            'Đồng hồ thông minh' => [
                ['Apple Watch Series 10', 10_490_000, 11_490_000], ['Samsung Galaxy Watch 7', 6_990_000, null], ['Garmin Forerunner 265', 9_490_000, null],
                ['Xiaomi Smart Band 9', 890_000, 990_000],
            ],
            'Phụ kiện' => [
                ['Sạc nhanh Anker 65W', 790_000, 990_000], ['Cáp USB-C 2m', 190_000, null], ['Chuột Logitech MX Master 3S', 2_290_000, 2_490_000],
                ['Bàn phím cơ Keychron K2', 1_990_000, null], ['Pin dự phòng 20000mAh', 590_000, 690_000], ['Ốp lưng MagSafe', 350_000, null],
            ],
        ];

        $products = collect();
        foreach ($catalog as $categoryName => $items) {
            $category = Category::query()->create([
                'name' => $categoryName,
                'slug' => Str::slug($categoryName),
                'description' => "Các sản phẩm {$categoryName} chính hãng.",
            ]);

            foreach ($items as $i => [$name, $price, $compareAt]) {
                $products->push(Product::query()->create([
                    'category_id' => $category->id,
                    'name' => $name,
                    'slug' => Str::slug($name),
                    'sku' => strtoupper(Str::substr(Str::slug($categoryName, ''), 0, 3)).'-'.str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT),
                    'description' => "{$name} chính hãng, bảo hành 12 tháng. Giao hàng toàn quốc, đổi trả trong 7 ngày.",
                    'price' => $price,
                    'compare_at_price' => $compareAt,
                    'stock' => $i === 1 ? 3 : 40 + $i * 5,
                    'is_active' => true,
                    'image_url' => 'https://picsum.photos/seed/'.Str::slug($name).'/600/600',
                ]));
            }
        }

        Coupon::query()->create(['code' => 'WELCOME10', 'type' => CouponType::Percent, 'value' => 10, 'max_discount' => 200_000, 'is_active' => true]);
        Coupon::query()->create(['code' => 'GIAM50K', 'type' => CouponType::Fixed, 'value' => 50_000, 'min_order_total' => 500_000, 'usage_limit' => 100, 'is_active' => true]);

        // Realistic order history for the dashboard, created through the real checkout flow
        Event::fake(); // no confirmation emails while seeding
        $cart = app(CartService::class);
        $checkout = app(CheckoutService::class);
        $orders = app(OrderService::class);
        $buyers = $others->push($customer);

        foreach (range(1, 25) as $n) {
            $buyer = $buyers->random();
            foreach ($products->random(fake()->numberBetween(1, 3)) as $product) {
                if ($product->fresh()->stock > 2) {
                    $cart->add($buyer, $product, fake()->numberBetween(1, 2));
                }
            }

            if ($buyer->cartItems()->doesntExist()) {
                continue;
            }

            $order = $checkout->placeOrder($buyer, [
                'shipping_name' => $buyer->name,
                'shipping_phone' => '09'.fake()->numerify('########'),
                'shipping_address' => fake()->streetAddress().', '.fake()->city(),
                'payment_method' => fake()->randomElement(PaymentMethod::cases())->value,
                'coupon_code' => $n % 5 === 0 ? 'WELCOME10' : null,
            ]);

            // Spread orders over the last 30 days and move them along the lifecycle
            $order->forceFill(['created_at' => now()->subDays(fake()->numberBetween(0, 29))->subMinutes(fake()->numberBetween(0, 600))])->save();

            $path = fake()->randomElement([[], [OrderStatus::Confirmed], [OrderStatus::Confirmed, OrderStatus::Shipping], [OrderStatus::Confirmed, OrderStatus::Shipping, OrderStatus::Completed], [OrderStatus::Cancelled]]);
            foreach ($path as $status) {
                $order = $orders->changeStatus($order, $status, $admin);
            }
        }
    }
}
