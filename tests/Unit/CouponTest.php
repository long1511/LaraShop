<?php

namespace Tests\Unit;

use App\Enums\CouponType;
use App\Models\Coupon;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

/**
 * Uses the Laravel test case: datetime casts need a database connection for the date format.
 */
class CouponTest extends TestCase
{
    private function coupon(array $attributes): Coupon
    {
        $coupon = new Coupon;
        $coupon->forceFill(array_merge([
            'code' => 'TEST',
            'type' => CouponType::Percent,
            'value' => 10,
            'min_order_total' => 0,
            'max_discount' => null,
            'usage_limit' => null,
            'used_count' => 0,
            'starts_at' => null,
            'expires_at' => null,
            'is_active' => true,
        ], $attributes));

        return $coupon;
    }

    public function test_percentage_discount_is_rounded_down_and_capped(): void
    {
        $this->assertSame(99_999, $this->coupon(['value' => 10])->discountFor(999_999));
        $this->assertSame(100_000, $this->coupon(['value' => 50, 'max_discount' => 100_000])->discountFor(1_000_000));
    }

    public function test_fixed_discount_never_exceeds_the_subtotal(): void
    {
        $coupon = $this->coupon(['type' => CouponType::Fixed, 'value' => 50_000]);

        $this->assertSame(50_000, $coupon->discountFor(300_000));
        $this->assertSame(20_000, $coupon->discountFor(20_000));
    }

    public function test_codes_are_normalised_to_upper_case(): void
    {
        $this->assertSame('WELCOME10', $this->coupon(['code' => ' welcome10 '])->code);
    }

    public function test_rejection_reasons(): void
    {
        $now = CarbonImmutable::parse('2026-12-21 10:00:00');

        $this->assertNull($this->coupon([])->rejectionReason(100_000, $now));
        $this->assertNotNull($this->coupon(['is_active' => false])->rejectionReason(100_000, $now));
        $this->assertNotNull($this->coupon(['starts_at' => '2026-12-25'])->rejectionReason(100_000, $now));
        $this->assertNotNull($this->coupon(['expires_at' => '2026-12-20'])->rejectionReason(100_000, $now));
        $this->assertNotNull($this->coupon(['usage_limit' => 5, 'used_count' => 5])->rejectionReason(100_000, $now));
        $this->assertNotNull($this->coupon(['min_order_total' => 500_000])->rejectionReason(100_000, $now));
    }
}
