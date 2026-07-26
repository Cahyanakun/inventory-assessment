<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class StockMovement extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'warehouse_id',
        'movement_type',
        'quantity',
        'reference_number',
        'notes',
        'moved_by',
    ];

    protected $casts = [
        'quantity' => 'integer',
    ];

    protected static function boot()
    {
        parent::boot();

        // Prevent saving zero quantity movements and enforce stock limits on out/transfer
        static::saving(function ($movement) {
            if ((int)$movement->quantity === 0) {
                throw new \InvalidArgumentException('Stock movement quantity cannot be zero.');
            }

            if ($movement->movement_type === 'out' || $movement->movement_type === 'transfer') {
                $requestedQty = abs($movement->quantity);
                $available = DB::table('product_warehouse')
                    ->where('product_id', $movement->product_id)
                    ->where('warehouse_id', $movement->warehouse_id)
                    ->value('quantity_on_hand') ?? 0;

                if ($requestedQty > $available) {
                    throw new \InvalidArgumentException('Insufficient stock in the selected warehouse.');
                }
            }
        });

        // Automatically update the product_warehouse pivot quantity_on_hand on creation
        static::created(function ($movement) {
            $pivot = DB::table('product_warehouse')
                ->where('product_id', $movement->product_id)
                ->where('warehouse_id', $movement->warehouse_id)
                ->first();

            if ($pivot) {
                $newQty = max(0, $pivot->quantity_on_hand + $movement->quantity);
                DB::table('product_warehouse')
                    ->where('id', $pivot->id)
                    ->update([
                        'quantity_on_hand' => $newQty,
                        'updated_at' => now(),
                    ]);
            } else {
                $newQty = max(0, $movement->quantity);
                DB::table('product_warehouse')->insert([
                    'product_id' => $movement->product_id,
                    'warehouse_id' => $movement->warehouse_id,
                    'quantity_on_hand' => $newQty,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }
}
