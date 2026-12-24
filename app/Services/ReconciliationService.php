<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use Carbon\CarbonInterface;

/**
 * Compares the provider's settlement report with our captured payments for a period.
 * Every captured payment must appear once in the report with the same amount, and the report
 * must not contain money we never recorded (for example a webhook that never arrived).
 */
class ReconciliationService
{
    /**
     * @param  iterable<array{provider_ref: string, amount: int|string}>  $settlement
     */
    public function reconcile(string $provider, iterable $settlement, CarbonInterface $from, CarbonInterface $to): ReconciliationReport
    {
        $report = new ReconciliationReport;

        /** @var array<string, int> $ours */
        $ours = Payment::query()
            ->where('provider', $provider)
            ->where('status', PaymentStatus::Succeeded)
            ->whereBetween('paid_at', [$from, $to])
            ->pluck('amount', 'provider_ref')
            ->map(fn ($amount) => (int) $amount)
            ->all();

        $seen = [];
        foreach ($settlement as $row) {
            $ref = (string) $row['provider_ref'];
            $theirs = (int) $row['amount'];
            $seen[$ref] = true;

            if (! array_key_exists($ref, $ours)) {
                $report->missingInSystem[] = $ref;
            } elseif ($ours[$ref] !== $theirs) {
                $report->amountMismatches[] = ['ref' => $ref, 'ours' => $ours[$ref], 'theirs' => $theirs];
            } else {
                $report->matched++;
            }
        }

        foreach (array_keys($ours) as $ref) {
            if (! isset($seen[$ref])) {
                $report->missingAtProvider[] = (string) $ref;
            }
        }

        return $report;
    }
}
