<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockMovementResource extends JsonResource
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
            'product' => [
                'id' => $this->product->id ?? null,
                'sku' => $this->product->sku ?? null,
                'name' => $this->product->name ?? null,
            ],
            'warehouse' => [
                'id' => $this->warehouse->id ?? null,
                'name' => $this->warehouse->name ?? null,
            ],
            'movement_type' => $this->movement_type,
            'quantity' => $this->quantity,
            'reference_number' => $this->reference_number,
            'notes' => $this->notes,
            'moved_by' => $this->moved_by,
            'created_at' => $this->created_at,
        ];
    }
}
