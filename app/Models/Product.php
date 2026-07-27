<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'sku',
        'name',
        'description',
        'unit_price',
        'weight_kg',
        'category',
        'is_active',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'weight_kg' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    protected static function booted()
    {
        static::deleting(function (Product $product) {
            if ($product->stockMovements()->exists()) {
                throw new \InvalidArgumentException('This product has existing stock movement history and cannot be deleted. Deactivate it instead.');
            }
        });
    }

    /**
     * SKU Mutator:
     * - Force uppercase format on SKU set.
     * - Enforce immutability: if the model already exists in the database ($this->exists),
     *   throw an exception if the SKU is modified to a different value.
     */
    public function setSkuAttribute($value)
    {
        $normalizedSku = strtoupper($value);

        if ($this->exists && $this->getOriginal('sku') !== $normalizedSku) {
            throw new \InvalidArgumentException('SKU is immutable and cannot be changed after creation.');
        }

        $this->attributes['sku'] = $normalizedSku;
    }

    public function warehouses(): BelongsToMany
    {
        return $this->belongsToMany(Warehouse::class, 'product_warehouse')
            ->withPivot('quantity_on_hand')
            ->withTimestamps();
    }

    public function getRouteKeyName(): string
    {
        return 'sku';
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
