<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Warehouse extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'location',
        'capacity_m3',
        'is_active',
    ];

    protected $casts = [
        'capacity_m3' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    protected static function boot()
    {
        parent::boot();

        static::updating(function ($warehouse) {
            if ($warehouse->isDirty('is_active') && !$warehouse->is_active) {
                $hasStock = \DB::table('product_warehouse')
                    ->where('warehouse_id', $warehouse->id)
                    ->where('quantity_on_hand', '>', 0)
                    ->exists();

                if ($hasStock) {
                    throw new \InvalidArgumentException('Warehouse contains active stock. Reset stock to 0 before deactivating.');
                }
            }
        });

        static::deleting(function ($warehouse) {
            $hasStockMovements = $warehouse->stockMovements()->exists();
            $hasPivotRecords = $warehouse->products()->exists();

            if ($hasStockMovements || $hasPivotRecords) {
                throw new \InvalidArgumentException('This warehouse has existing stock movement history and/or product stock records and cannot be deleted. Deactivate it instead.');
            }
        });
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Calculate the capacity utilization percentage.
     *
     * ASSUMPTION: We assume an average inventory density of 1,000 kg per 1 cubic meter (1 metric ton/m3).
     * Thus, the total capacity of the warehouse in kilograms is capacity_m3 * 1000.
     * The occupied capacity is the sum of weight_kg * quantity_on_hand for all products stored.
     */
    public function capacityUtilization(): float
    {
        if ($this->capacity_m3 <= 0) {
            return 0.0;
        }

        // Calculate total weight of stored products
        $totalWeightKg = $this->products->sum(function ($product) {
            return $product->weight_kg * ($product->pivot->quantity_on_hand ?? 0);
        });

        // Compute capacity in kg based on 1000 kg/m3 density assumption
        $capacityKg = $this->capacity_m3 * 1000;

        return round(($totalWeightKg / $capacityKg) * 100, 2);
    }

    public function getCapacityUtilizationAttribute(): float
    {
        return $this->capacityUtilization();
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_warehouse')
            ->withPivot('quantity_on_hand')
            ->withTimestamps();
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
