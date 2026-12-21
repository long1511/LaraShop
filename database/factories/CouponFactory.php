<?php

namespace Database\Factories;

use App\Enums\CouponType;
use App\Models\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Coupon>
 */
class CouponFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'CODE'.strtoupper(Str::random(6)),
            'type' => CouponType::Percent,
            'value' => 10,
            'min_order_total' => 0,
            'max_discount' => null,
            'usage_limit' => null,
            'starts_at' => null,
            'expires_at' => null,
            'is_active' => true,
        ];
    }

    public function fixed(int $amount): static
    {
        return $this->state(fn () => ['type' => CouponType::Fixed, 'value' => $amount]);
    }

    public function percent(int $percent, ?int $maxDiscount = null): static
    {
        return $this->state(fn () => ['type' => CouponType::Percent, 'value' => $percent, 'max_discount' => $maxDiscount]);
    }
}
