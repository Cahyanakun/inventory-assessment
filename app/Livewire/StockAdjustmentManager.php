<?php

namespace App\Livewire;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Validate;
use Livewire\Component;

/**
 * Stock Adjustment Manager — Data Flow
 * ─────────────────────────────────────
 * 1. User selects a Product from the <select> dropdown (wire:model.live → triggers re-render).
 * 2. User selects a Warehouse from the <select> dropdown (wire:model.live → triggers re-render).
 * 3. `availableStock` is a public property kept in sync via `updatedProductId` / `updatedWarehouseId`
 *    lifecycle hooks. It is rendered into the Blade template AND exposed via $wire so Alpine's
 *    `get max()` getter can read it reactively after each Livewire DOM morph.
 * 4. The quantity stepper uses @entangle('quantity') to bind Alpine `qty` ↔ Livewire $quantity.
 *    +/- clicks update `qty` instantly (no network round-trip). Alpine enforces min/max bounds.
 * 5. On submit(), server-side #[Validate] rules run first, then we re-check the quantity
 *    against availableStock (mirroring BR3 from Section A/B). Even though the StockMovement
 *    model boot() hook already enforces this for `out` movements, it does NOT run the check
 *    for `adjustment` type — so the explicit guard here is necessary. We also cannot reuse
 *    Filament's form validation infrastructure directly from a Livewire component since
 *    Filament forms are tied to Filament's Schema/Form pipeline.
 * 6. A DB::transaction() wraps the StockMovement creation. The model's `created` boot hook
 *    automatically updates quantity_on_hand in the pivot table — we don't need to do it
 *    manually here, avoiding logic duplication.
 * 7. On success: form is reset and a `stock-adjusted` browser event is dispatched so the
 *    Alpine toast listener can display a success notification.
 * 8. On failure (validation or DB exception): Livewire surfaces errors via the standard
 *    error bag, and a `stock-adjustment-failed` event is dispatched for the error toast.
 */
class StockAdjustmentManager extends Component
{
    #[Validate('required|exists:products,id')]
    public ?int $productId = null;

    #[Validate('required|exists:warehouses,id')]
    public ?int $warehouseId = null;

    #[Validate('required|integer|min:1')]
    public ?int $quantity = null;

    #[Validate('required|string|min:5')]
    public string $reason = '';

    /**
     * Public property so it's exposed to Alpine via $wire.availableStock
     * and also rendered reactively in Blade. Updated whenever productId or warehouseId changes.
     */
    public int $availableStock = 0;

    // ─── Lifecycle Hooks ──────────────────────────────────────────────────────

    public function updatedProductId(): void
    {
        $this->refreshAvailableStock();
        $this->quantity = null;
    }

    public function updatedWarehouseId(): void
    {
        $this->refreshAvailableStock();
        $this->quantity = null;
    }

    private function refreshAvailableStock(): void
    {
        if (! $this->productId || ! $this->warehouseId) {
            $this->availableStock = 0;
            return;
        }

        $this->availableStock = DB::table('product_warehouse')
            ->where('product_id', $this->productId)
            ->where('warehouse_id', $this->warehouseId)
            ->value('quantity_on_hand') ?? 0;
    }

    // ─── Computed Properties ──────────────────────────────────────────────────

    /**
     * Computed: all active products for the dropdown.
     */
    #[Computed]
    public function products()
    {
        return Product::active()
            ->orderBy('name')
            ->get(['id', 'name', 'sku']);
    }

    /**
     * Computed: all active warehouses for the dropdown.
     */
    #[Computed]
    public function warehouses()
    {
        return Warehouse::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'location']);
    }

    /**
     * Listens for the `product-selected` browser event (e.g., dispatched by a search-as-you-type
     * component) and sets the productId accordingly.
     */
    #[On('product-selected')]
    public function onProductSelected(int $id): void
    {
        $this->productId = $id;
        $this->refreshAvailableStock();
    }

    // ─── Submit ───────────────────────────────────────────────────────────────

    /**
     * Submit the stock adjustment.
     */
    public function submit(): void
    {
        $this->validate();

        // BR3 equivalent for adjustments: quantity must not exceed current stock.
        // The StockMovement model's boot() saving hook enforces this for `out` and `transfer`
        // movement types, but NOT for `adjustment` — so we guard explicitly here.
        // We also can't reuse Filament form validation from a Livewire context.
        if ($this->quantity > $this->availableStock) {
            $this->addError('quantity', "Adjustment quantity ({$this->quantity}) exceeds available stock ({$this->availableStock}).");
            return;
        }

        try {
            DB::transaction(function () {
                // Quantity is stored as negative since an adjustment decreases stock.
                // The model's `created` boot hook applies this delta to the pivot automatically.
                StockMovement::create([
                    'product_id'       => $this->productId,
                    'warehouse_id'     => $this->warehouseId,
                    'movement_type'    => 'adjustment',
                    'quantity'         => -abs($this->quantity), // negative = decrease
                    'reference_number' => 'ADJ-' . now()->format('YmdHis'),
                    'notes'            => $this->reason,
                    'moved_by'         => Auth::user()->name,
                ]);
            });

            $this->reset(['productId', 'warehouseId', 'quantity', 'reason']);
            $this->availableStock = 0;
            $this->dispatch('stock-adjusted');

        } catch (\Throwable $e) {
            $this->dispatch('stock-adjustment-failed', message: $e->getMessage());
        }
    }

    public function render()
    {
        return view('livewire.stock-adjustment-manager')
            ->layout('components.layouts.stock-adjustment');
    }
}
