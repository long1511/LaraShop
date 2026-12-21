<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $name = ucfirst(fake()->unique()->words(3, true));

        return [
            'category_id' => Category::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 999999),
            'sku' => 'SKU-'.strtoupper(Str::random(8)),
            'description' => fake()->paragraph(),
            'price' => fake()->numberBetween(10, 500) * 10_000,
            'compare_at_price' => null,
            'stock' => fake()->numberBetween(10, 100),
            'is_active' => true,
            'image_url' => null,
        ];
    }

    public function price(int $price): static
    {
        return $this->state(fn () => ['price' => $price]);
    }

    public function stock(int $stock): static
    {
        return $this->state(fn () => ['stock' => $stock]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
