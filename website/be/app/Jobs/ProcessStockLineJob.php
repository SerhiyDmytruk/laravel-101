<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use App\Models\Product;
use App\Models\ProductStock;
use DateTimeZone;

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
        $product = Product::firstOrCreate(['sku' => $this->row['sku']]);

        ProductStock::updateOrCreate(
            ['product_id' => $product->id],
            [
                'qty'          => $this->row['qty'],
                'im_timestamp' => $this->row['updated_at']->setTimezone(new DateTimeZone('UTC')),
            ]
        );

        Log::info('stock line', $this->row);
    }


    public function tags(): array
    {
        return ['stock', 'sku:'.$this->row['sku']];
    }

}
