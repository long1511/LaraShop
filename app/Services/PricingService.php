<?php

namespace App\Services;

use App\Models\Coupon;

/**
 * Single place for price rules, used by the cart preview and by checkout,
 * so the customer always sees exactly what will be charged.
 */
class PricingService
{
    public const FREE_SHIPPING_THRESHOLD = 500_000;

    public const SHIPPING_FEE = 30_000;

    public function shippingFeeFor(int $subtotalAfterDiscount): int
    {
        if ($subtotalAfterDiscount <= 0) {
            return 0;
        }

        return $subtotalAfterDiscount >= self::FREE_SHIPPING_THRESHOLD ? 0 : self::SHIPPING_FEE;
    }

    public function quote(int $subtotal, ?Coupon $coupon = null): PriceQuote
    {
        $discount = $coupon?->discountFor($subtotal) ?? 0;
        $afterDiscount = $subtotal - $discount;
        $shipping = $this->shippingFeeFor($afterDiscount);

        return new PriceQuote(
            subtotal: $subtotal,
            discount: $discount,
            shippingFee: $shipping,
            total: $afterDiscount + $shipping,
            couponCode: $coupon?->code,
        );
    }
}
