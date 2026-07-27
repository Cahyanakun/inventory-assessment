<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\WarehouseStockResource;
use App\Models\Warehouse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class WarehouseController extends Controller
{
    /**
     * Display the stock list of a warehouse.
     */
    public function stock(Warehouse $warehouse)
    {
        // Retrieve products associated with this warehouse via pivot
        $products = $warehouse->products()->get();

        return WarehouseStockResource::collection($products)->additional(['success' => true]);
    }

    /**
     * Display the aggregated stock value report per warehouse.
     */
    public function stockReport()
    {
        // Cache the aggregation query for 15 minutes, tagged with 'stock-report'
        $report = Cache::tags(['stock-report'])->remember('stock-report:v1', now()->addMinutes(15), function () {
            return DB::table('warehouses')
                ->leftJoin('product_warehouse', 'warehouses.id', '=', 'product_warehouse.warehouse_id')
                ->leftJoin('products', 'product_warehouse.product_id', '=', 'products.id')
                ->select(
                    'warehouses.id as warehouse_id',
                    'warehouses.name as warehouse_name',
                    DB::raw('CAST(COALESCE(SUM(products.unit_price * product_warehouse.quantity_on_hand), 0) AS DECIMAL(16, 2)) as total_value')
                )
                ->groupBy('warehouses.id', 'warehouses.name')
                ->get()
                ->map(fn($item) => (array) $item)
                ->toArray();
        });

        return response()->json([
            'success' => true,
            'data' => $report,
        ]);
    }
}
