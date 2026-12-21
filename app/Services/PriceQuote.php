<?php

namespace App\Services;

/**
 * Immutable price breakdown of a cart or order (all amounts in VND).
 */
final readonly class PriceQuote
{
    public function __construct(
        public int $subtotal,
        public int $discount,
        public int $shippingFee,
        public int $total,
        public ?string $couponCode = null,
    ) {}

    /** @return array<string, int|string|null> */
    public function toArray(): array
    {
        return [
            'subtotal' => $this->subtotal,
            'discount' => $this->discount,
            'shipping_fee' => $this->shippingFee,
            'total' => $this->total,
            'coupon_code' => $this->couponCode,
        ];
    }
}
