<?php

namespace App\Jobs;

use App\Enums\StockImportOutcomeType;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\StockImportOutcome;
use DateTimeZone;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class ProcessStockLineJob implements ShouldQueue
{
    use Queueable;

    public $tries = 3;

    public $backoff = [5, 30];

    public $timeout = 30;

    /**
     * Create a new job instance.
     */
    public function __construct(public array $row) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Log::info('stock line', $this->row);

        $sku = $this->row['sku'];
        $incoming = $this->row['updated_at']->setTimezone(new DateTimeZone('UTC'));

        $product = Product::firstOrCreate(['sku' => $sku]);
        $stock = $product->stock;

        if ($stock !== null && $incoming <= $stock->im_timestamp) {
            StockImportOutcome::create([
                'sku' => $sku,
                'outcome' => StockImportOutcomeType::NOT_NEWER,
                'reason' => 'incoming '.$incoming->format('Y-m-d H:i:s.u')
                            .' <= current '.$stock->im_timestamp->format('Y-m-d H:i:s.u'),
            ]);

            return;
        }

        ProductStock::updateOrCreate(
            ['product_id' => $product->id],
            [
                'qty' => $this->row['qty'],
                'im_timestamp' => $incoming,
            ]
        );

        StockImportOutcome::create([
            'sku' => $sku,
            'outcome' => StockImportOutcomeType::APPLIED,
        ]);
    }

    public function tags(): array
    {
        return ['stock', 'sku:'.$this->row['sku']];
    }
}
