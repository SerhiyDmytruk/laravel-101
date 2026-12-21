<?php

namespace App\Jobs;

use DateTimeImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PushStockToMarketplaceJob implements ShouldQueue
{
    use Queueable;

    public $tries = 3;

    public $backoff = [5, 30];

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $sku,
        public int $qty,
        public DateTimeImmutable $imTimestamp,
        public int $outcomeId,
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $payload = [
            'sku' => $this->sku,
            'qty' => $this->qty,
            'im_timestamp' => $this->imTimestamp->format('Y-m-d H:i:s.u'),
            'outcome_id' => $this->outcomeId,
        ];

        if (config('marketplace.mode') === 'http') {
            // throw(): 4xx/5xx becomes an exception → $tries/$backoff retry the job
            Http::connectTimeout(3)
                ->timeout(10)
                ->post(config('marketplace.url'), $payload)
                ->throw();

            return;
        }

        // log mode: nothing is sent, so the result is SIMULATED, not "delivered"
        Log::info('marketplace.stock.push', [...$payload, 'result' => 'SIMULATED']);
    }
}
