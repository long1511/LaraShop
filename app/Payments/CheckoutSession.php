<?php

namespace App\Payments;

final readonly class CheckoutSession
{
    public function __construct(
        public string $providerRef,
        public string $redirectUrl,
    ) {}
}
