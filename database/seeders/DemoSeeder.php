<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::transaction(function () {
            // 1. Create 5 warehouses using WarehouseFactory
            $warehouses = Warehouse::factory()->count(5)->create();

            // 2. Create 50 products using ProductFactory
            $products = Product::factory()->count(50)->create();

            // 3. For each product, create 1-3 product_warehouse pivot rows
            foreach ($products as $product) {
                $numWarehouses = rand(1, 3);
                $assignedWarehouses = $warehouses->random($numWarehouses);

                $pivotData = [];
                foreach ($assignedWarehouses as $warehouse) {
                    $pivotData[$warehouse->id] = [
                        'quantity_on_hand' => rand(0, 1000),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
                $product->warehouses()->attach($pivotData);
            }

            // 4. Create 200 stock_movements total, distributed randomly
            $productIds = $products->pluck('id')->toArray();
            $warehouseIds = $warehouses->pluck('id')->toArray();

            StockMovement::factory()->count(200)->create(function () use ($productIds, $warehouseIds) {
                return [
                    'product_id' => $productIds[array_rand($productIds)],
                    'warehouse_id' => $warehouseIds[array_rand($warehouseIds)],
                ];
            });
        });
    }
}
