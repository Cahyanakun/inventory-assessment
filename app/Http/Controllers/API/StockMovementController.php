<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\API\StoreStockMovementRequest;
use App\Http\Resources\StockMovementResource;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockMovementController extends Controller
{
    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreStockMovementRequest $request)
    {
        // 1. Resolve product by SKU
        $product = Product::where('sku', $request->product_sku)->firstOrFail();

        try {
            // 2. Perform creation within a database transaction
            $movement = DB::transaction(function () use ($request, $product) {
                return StockMovement::create([
                    'product_id' => $product->id,
                    'warehouse_id' => $request->warehouse_id,
                    'movement_type' => $request->movement_type,
                    'quantity' => $request->quantity,
                    'reference_number' => $request->reference_number,
                    'notes' => $request->notes,
                    'moved_by' => $request->moved_by,
                ]);
            });
        } catch (\InvalidArgumentException $e) {
            // Translate model-level validation exceptions into HTTP 422 responses
            throw ValidationException::withMessages([
                'quantity' => [$e->getMessage()],
            ]);
        }

        // 3. Load product and warehouse relations
        $movement->load(['product', 'warehouse']);

        // 4. Return via API resource with a 201 Created status code
        return (new StockMovementResource($movement))
            ->additional(['success' => true])
            ->response()
            ->setStatusCode(201);
    }
}
