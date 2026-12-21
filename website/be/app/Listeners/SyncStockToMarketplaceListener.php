<?php

namespace App\Listeners;

use App\Events\StockApplied;
use App\Jobs\PushStockToMarketplaceJob;
use Illuminate\Contracts\Queue\ShouldQueue;

class SyncStockToMarketplaceListener implements ShouldQueue
{
    public $tries = 3;

    /**
     * Create the event listener.
     */
    public function __construct() {}

    public function viaQueue(): string
    {
        return 'marketplace';
    }

    /**
     * Handle the event.
     */
    public function handle(StockApplied $event): void
    {
        PushStockToMarketplaceJob::dispatch(
            $event->sku,
            $event->qty,
            $event->imTimestamp,
            $event->outcomeId,
        )->onQueue('marketplace');
    }
}
