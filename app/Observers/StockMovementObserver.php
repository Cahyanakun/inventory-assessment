<?php

namespace App\Observers;

use App\Models\StockMovement;
use Illuminate\Support\Facades\Cache;

class StockMovementObserver
{
    /**
     * Handle the StockMovement "created" event.
     */
    public function created(StockMovement $stockMovement): void
    {
        Cache::tags(['stock-report'])->flush();
    }

    /**
     * Handle the StockMovement "updated" event.
     */
    public function updated(StockMovement $stockMovement): void
    {
        Cache::tags(['stock-report'])->flush();
    }

    /**
     * Handle the StockMovement "deleted" event.
     */
    public function deleted(StockMovement $stockMovement): void
    {
        Cache::tags(['stock-report'])->flush();
    }
}
