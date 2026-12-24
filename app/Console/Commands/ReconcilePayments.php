<?php

namespace App\Console\Commands;

use App\Services\ReconciliationService;
use Carbon\CarbonImmutable;
use Generator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use SplFileObject;

class ReconcilePayments extends Command
{
    protected $signature = 'payments:reconcile
        {file : Settlement CSV from the provider (header: provider_ref,amount)}
        {--provider=sandbox}
        {--date= : Settlement day, Y-m-d (default: yesterday)}';

    protected $description = 'Compare a provider settlement file with captured payments for one day';

    public function handle(ReconciliationService $service): int
    {
        $path = (string) $this->argument('file');
        if (! is_readable($path)) {
            $this->error("Cannot read {$path}");

            return self::FAILURE;
        }

        $provider = (string) $this->option('provider');
        $day = $this->option('date')
            ? CarbonImmutable::createFromFormat('Y-m-d', (string) $this->option('date'))->startOfDay()
            : CarbonImmutable::yesterday();

        // Cache lock (Redis in production): two schedulers cannot reconcile the same day at once
        $lock = Cache::lock("payments:reconcile:{$provider}:{$day->toDateString()}", 600);
        if (! $lock->get()) {
            $this->warn('Another reconciliation for this day is running.');

            return self::FAILURE;
        }

        try {
            $report = $service->reconcile($provider, $this->rows($path), $day, $day->endOfDay());
        } finally {
            $lock->release();
        }

        $this->info("Matched: {$report->matched}");
        foreach ($report->missingInSystem as $ref) {
            $this->line("<error>Missing in system</error> {$ref}");
        }
        foreach ($report->missingAtProvider as $ref) {
            $this->line("<error>Missing at provider</error> {$ref}");
        }
        foreach ($report->amountMismatches as $m) {
            $this->line("<error>Amount mismatch</error> {$m['ref']}: ours {$m['ours']}, theirs {$m['theirs']}");
        }

        return $report->isClean() ? self::SUCCESS : self::FAILURE;
    }

    /** @return Generator<int, array{provider_ref: string, amount: string}> */
    private function rows(string $path): Generator
    {
        $file = new SplFileObject($path);
        $file->setCsvControl(',', '"', '');
        $file->setFlags(SplFileObject::READ_CSV | SplFileObject::SKIP_EMPTY | SplFileObject::READ_AHEAD | SplFileObject::DROP_NEW_LINE);

        $header = null;
        foreach ($file as $row) {
            if (! is_array($row) || $row === [null]) {
                continue;
            }
            if ($header === null) {
                $header = array_map('trim', $row);

                continue;
            }
            $data = array_combine($header, array_map('trim', $row));
            yield ['provider_ref' => (string) $data['provider_ref'], 'amount' => (string) $data['amount']];
        }
    }
}
