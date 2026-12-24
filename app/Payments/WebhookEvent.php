<?php

namespace App\Payments;

final readonly class WebhookEvent
{
    public const SUCCEEDED = 'payment.succeeded';

    public const FAILED = 'payment.failed';

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public string $id,
        public string $type,
        public string $providerRef,
        public int $amount,
        public string $currency,
        public array $payload,
        public ?string $failureReason = null,
    ) {}
}
