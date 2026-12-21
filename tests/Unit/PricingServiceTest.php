<?php

namespace Tests\Unit;

use App\Services\PricingService;
use App\Support\Money;
use PHPUnit\Framework\TestCase;

class PricingServiceTest extends TestCase
{
    public function test_shipping_fee_rules(): void
    {
        $pricing = new PricingService;

        $this->assertSame(0, $pricing->shippingFeeFor(0));
        $this->assertSame(PricingService::SHIPPING_FEE, $pricing->shippingFeeFor(PricingService::FREE_SHIPPING_THRESHOLD - 1));
        $this->assertSame(0, $pricing->shippingFeeFor(PricingService::FREE_SHIPPING_THRESHOLD));
    }

    public function test_quote_without_coupon(): void
    {
        $quote = (new PricingService)->quote(200_000);

        $this->assertSame(200_000, $quote->subtotal);
        $this->assertSame(0, $quote->discount);
        $this->assertSame(230_000, $quote->total);
    }

    public function test_money_is_formatted_the_vietnamese_way(): void
    {
        $this->assertSame('1.250.000 ₫', Money::format(1_250_000));
        $this->assertSame('0 ₫', Money::format(null));
    }
}
