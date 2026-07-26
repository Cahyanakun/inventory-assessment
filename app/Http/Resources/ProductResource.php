<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sku' => $this->sku,
            'name' => $this->name,
            'description' => $this->description,
            'unit_price' => $this->unit_price,
            'weight_kg' => $this->weight_kg,
            'category' => $this->category,
            'is_active' => $this->is_active,
            'warehouses' => $this->whenLoaded('warehouses', function () {
                return $this->warehouses->map(fn ($warehouse) => [
                    'id' => $warehouse->id,
                    'name' => $warehouse->name,
                    'location' => $warehouse->location,
                    'quantity_on_hand' => (int)$warehouse->pivot->quantity_on_hand,
                ]);
            }),
        ];
    }
}
