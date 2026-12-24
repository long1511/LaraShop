<?php

namespace Tests\Feature\Payments;

use App\Models\Payment;
use App\Services\ReconciliationService;
use Carbon\CarbonImmutable;

class ReconciliationTest extends PaymentTestCase
{
    private function paidOn(string $day, int $price): Payment
    {
        $payment = $this->pendingPayment($this->onlineOrder(price: $price));
        $this->succeed($payment);
        $payment->refresh();
        $payment->update(['paid_at' => CarbonImmutable::parse($day.' 10:00')]);

        return $payment;
    }

    public function test_the_report_finds_every_kind_of_difference(): void
    {
        $ok = $this->paidOn('2026-12-20', 100_000);
        $wrongAmount = $this->paidOn('2026-12-20', 200_000);
        $notSettled = $this->paidOn('2026-12-20', 300_000);
        $otherDay = $this->paidOn('2026-12-21', 400_000);

        $report = app(ReconciliationService::class)->reconcile('sandbox', [
            ['provider_ref' => $ok->provider_ref, 'amount' => (string) $ok->amount],
            ['provider_ref' => $wrongAmount->provider_ref, 'amount' => $wrongAmount->amount - 1000],
            ['provider_ref' => 'sbx_we_never_saw', 'amount' => 50_000],
        ], CarbonImmutable::parse('2026-12-20')->startOfDay(), CarbonImmutable::parse('2026-12-20')->endOfDay());

        $this->assertSame(1, $report->matched);
        $this->assertSame(['sbx_we_never_saw'], $report->missingInSystem);
        $this->assertSame([$notSettled->provider_ref], $report->missingAtProvider);
        $this->assertSame([['ref' => $wrongAmount->provider_ref, 'ours' => $wrongAmount->amount, 'theirs' => $wrongAmount->amount - 1000]], $report->amountMismatches);
        $this->assertNotContains($otherDay->provider_ref, $report->missingAtProvider);
        $this->assertFalse($report->isClean());
    }

    public function test_the_command_succeeds_only_when_the_books_balance(): void
    {
        $payment = $this->paidOn('2026-12-20', 100_000);
        $file = tempnam(sys_get_temp_dir(), 'settle');

        file_put_contents($file, "provider_ref,amount\n{$payment->provider_ref},{$payment->amount}\n");
        $this->artisan('payments:reconcile', ['file' => $file, '--date' => '2026-12-20'])
            ->expectsOutputToContain('Matched: 1')
            ->assertSuccessful();

        file_put_contents($file, "provider_ref,amount\n{$payment->provider_ref},1\n");
        $this->artisan('payments:reconcile', ['file' => $file, '--date' => '2026-12-20'])
            ->expectsOutputToContain('Amount mismatch')
            ->assertFailed();

        unlink($file);
    }
}
