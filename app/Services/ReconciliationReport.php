<?php

namespace App\Services;

final class ReconciliationReport
{
    public int $matched = 0;

    /** @var list<string> in the provider's file but not paid in our system */
    public array $missingInSystem = [];

    /** @var list<string> paid in our system but absent from the provider's file */
    public array $missingAtProvider = [];

    /** @var list<array{ref: string, ours: int, theirs: int}> */
    public array $amountMismatches = [];

    public function isClean(): bool
    {
        return $this->missingInSystem === [] && $this->missingAtProvider === [] && $this->amountMismatches === [];
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'matched' => $this->matched,
            'missing_in_system' => $this->missingInSystem,
            'missing_at_provider' => $this->missingAtProvider,
            'amount_mismatches' => $this->amountMismatches,
        ];
    }
}
