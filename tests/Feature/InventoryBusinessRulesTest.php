<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryBusinessRulesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * BR1: A product cannot be created with a duplicate SKU.
     */
    public function test_product_sku_must_be_unique(): void
    {
        Product::factory()->create(['sku' => 'SKU-DUPE1']);

        $this->expectException(QueryException::class);

        Product::factory()->create(['sku' => 'SKU-DUPE1']);
    }

    /**
     * BR1: A product's SKU cannot be changed after creation.
     */
    public function test_product_sku_is_immutable_after_creation(): void
    {
        $product = Product::factory()->create(['sku' => 'SKU-MUTABLE']);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('SKU is immutable and cannot be changed after creation.');

        $product->sku = 'SKU-MUTATED';
        $product->save();
    }

    /**
     * BR2: A warehouse cannot be deactivated while it has products with quantity_on_hand > 0.
     */
    public function test_warehouse_cannot_be_deactivated_with_existing_stock(): void
    {
        $warehouse = Warehouse::factory()->create(['is_active' => true]);
        $product = Product::factory()->create(['is_active' => true]);

        // Attach product to warehouse with quantity > 0
        $warehouse->products()->attach($product->id, [
            'quantity_on_hand' => 150,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Warehouse contains active stock. Reset stock to 0 before deactivating.');

        $warehouse->is_active = false;
        $warehouse->save();
    }

    /**
     * BR3: A stock movement of type 'out' fails validation if requested quantity exceeds available stock.
     */
    public function test_outbound_movement_fails_if_quantity_exceeds_available_stock(): void
    {
        $warehouse = Warehouse::factory()->create(['is_active' => true]);
        $product = Product::factory()->create(['is_active' => true]);

        // Attach product to warehouse with quantity = 100
        $warehouse->products()->attach($product->id, [
            'quantity_on_hand' => 100,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Insufficient stock in the selected warehouse.');

        // Attempting to move out 120 (stored as -120), exceeding 100
        StockMovement::create([
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'movement_type' => 'out',
            'quantity' => -120,
            'moved_by' => 'Test Operator',
        ]);
    }

    /**
     * BR5: A stock movement with quantity = 0 fails validation.
     */
    public function test_stock_movement_quantity_cannot_be_zero(): void
    {
        $warehouse = Warehouse::factory()->create(['is_active' => true]);
        $product = Product::factory()->create(['is_active' => true]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Stock movement quantity cannot be zero.');

        StockMovement::create([
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'movement_type' => 'in',
            'quantity' => 0,
            'moved_by' => 'Test Operator',
        ]);
    }

    /**
     * A product with existing stock movements cannot be deleted.
     */
    public function test_product_with_stock_movements_cannot_be_deleted(): void
    {
        $product = Product::factory()->create();
        $warehouse = Warehouse::factory()->create();

        StockMovement::create([
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'movement_type' => 'in',
            'quantity' => 10,
            'moved_by' => 'Test Operator',
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('This product has existing stock movement history and cannot be deleted. Deactivate it instead.');

        $product->delete();
    }

    /**
     * A product without stock movements can be deleted.
     */
    public function test_product_without_stock_movements_can_be_deleted(): void
    {
        $product = Product::factory()->create();

        $product->delete();

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    /**
     * A warehouse with existing stock movements cannot be deleted.
     */
    public function test_warehouse_with_stock_movements_cannot_be_deleted(): void
    {
        $product = Product::factory()->create();
        $warehouse = Warehouse::factory()->create();

        StockMovement::create([
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'movement_type' => 'in',
            'quantity' => 10,
            'moved_by' => 'Test Operator',
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('This warehouse has existing stock movement history and/or product stock records and cannot be deleted. Deactivate it instead.');

        $warehouse->delete();
    }

    /**
     * A warehouse with active product stock records cannot be deleted.
     */
    public function test_warehouse_with_product_stock_records_cannot_be_deleted(): void
    {
        $product = Product::factory()->create();
        $warehouse = Warehouse::factory()->create();

        $warehouse->products()->attach($product->id, [
            'quantity_on_hand' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('This warehouse has existing stock movement history and/or product stock records and cannot be deleted. Deactivate it instead.');

        $warehouse->delete();
    }

    /**
     * A warehouse without related records can be deleted.
     */
    public function test_warehouse_without_related_records_can_be_deleted(): void
    {
        $warehouse = Warehouse::factory()->create();

        $warehouse->delete();

        $this->assertDatabaseMissing('warehouses', ['id' => $warehouse->id]);
    }
}
