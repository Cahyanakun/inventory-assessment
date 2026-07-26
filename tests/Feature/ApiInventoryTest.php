<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiInventoryTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create and authenticate user using Sanctum
        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user);
    }

    /**
     * Test paginated product list with search and filters.
     */
    public function test_get_products_with_filters(): void
    {
        Product::factory()->create([
            'sku' => 'SKU-AAAAA',
            'name' => 'Steel Rod',
            'category' => 'raw_material',
            'is_active' => true,
        ]);

        Product::factory()->create([
            'sku' => 'SKU-BBBBB',
            'name' => 'Copper Pipe',
            'category' => 'raw_material',
            'is_active' => false,
        ]);

        Product::factory()->create([
            'sku' => 'SKU-CCCCC',
            'name' => 'Cardboard Box',
            'category' => 'packaging',
            'is_active' => true,
        ]);

        // Filter by category
        $response = $this->getJson('/api/v1/products?category=raw_material');
        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'data');

        // Filter by active status
        $response = $this->getJson('/api/v1/products?is_active=false');
        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.sku', 'SKU-BBBBB');

        // Search filter
        $response = $this->getJson('/api/v1/products?search=Cardboard');
        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.sku', 'SKU-CCCCC');
    }

    /**
     * Test route model binding by SKU on show endpoint.
     */
    public function test_show_product_route_binding_by_sku(): void
    {
        $product = Product::factory()->create([
            'sku' => 'SKU-TARGET',
            'name' => 'Target Product',
        ]);

        // Binding SKU matches
        $response = $this->getJson('/api/v1/products/SKU-TARGET');
        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $product->id)
            ->assertJsonPath('data.name', 'Target Product');

        // Invalid SKU returns 404
        $response = $this->getJson('/api/v1/products/SKU-INVALID');
        $response->assertStatus(404);
    }

    /**
     * Test validation on posting outbound stock movement with insufficient stock (BR3).
     */
    public function test_store_stock_movement_outbound_fails_on_insufficient_stock(): void
    {
        $warehouse = Warehouse::factory()->create(['is_active' => true]);
        $product = Product::factory()->create([
            'sku' => 'SKU-STOCKY',
            'is_active' => true,
        ]);

        $warehouse->products()->attach($product->id, [
            'quantity_on_hand' => 50,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $payload = [
            'product_sku' => 'SKU-STOCKY',
            'warehouse_id' => $warehouse->id,
            'movement_type' => 'out',
            'quantity' => -60, // absolute value (60) > available (50)
            'moved_by' => 'API Client Test',
        ];

        $response = $this->postJson('/api/v1/stock-movements', $payload);
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['quantity']);
    }

    /**
     * Test validation on posting stock movement with quantity = 0 (BR5).
     */
    public function test_store_stock_movement_fails_on_zero_quantity(): void
    {
        $warehouse = Warehouse::factory()->create(['is_active' => true]);
        $product = Product::factory()->create([
            'sku' => 'SKU-STOCKY',
            'is_active' => true,
        ]);

        $payload = [
            'product_sku' => 'SKU-STOCKY',
            'warehouse_id' => $warehouse->id,
            'movement_type' => 'in',
            'quantity' => 0, // Invalid quantity
            'moved_by' => 'API Client Test',
        ];

        $response = $this->postJson('/api/v1/stock-movements', $payload);
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['quantity']);
    }

    /**
     * Test listing warehouse stocks.
     */
    public function test_warehouse_stock_endpoint(): void
    {
        $warehouse = Warehouse::factory()->create(['is_active' => true]);
        $product1 = Product::factory()->create(['is_active' => true]);
        $product2 = Product::factory()->create(['is_active' => true]);

        $warehouse->products()->attach($product1->id, ['quantity_on_hand' => 150]);
        $warehouse->products()->attach($product2->id, ['quantity_on_hand' => 300]);

        $response = $this->getJson("/api/v1/warehouses/{$warehouse->id}/stock");
        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment([
                'sku' => $product1->sku,
                'quantity_on_hand' => 150,
            ])
            ->assertJsonFragment([
                'sku' => $product2->sku,
                'quantity_on_hand' => 300,
            ]);
    }

    /**
     * Test stock report aggregated warehouse calculations.
     */
    public function test_stock_report_aggregates_total_value(): void
    {
        $warehouse1 = Warehouse::factory()->create(['name' => 'Hub Jakarta']);
        $warehouse2 = Warehouse::factory()->create(['name' => 'Hub Surabaya']);

        $product1 = Product::factory()->create(['unit_price' => 10000.00]); // IDR 10K
        $product2 = Product::factory()->create(['unit_price' => 50000.00]); // IDR 50K

        // WH 1: product 1 (quantity 10) = 100,000; product 2 (quantity 5) = 250,000. Total = 350,000.
        $warehouse1->products()->attach($product1->id, ['quantity_on_hand' => 10]);
        $warehouse1->products()->attach($product2->id, ['quantity_on_hand' => 5]);

        // WH 2: product 2 (quantity 2) = 100,000. Total = 100,000.
        $warehouse2->products()->attach($product2->id, ['quantity_on_hand' => 2]);

        $response = $this->getJson('/api/v1/stock-report');
        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonFragment([
                'warehouse_id' => $warehouse1->id,
                'warehouse_name' => 'Hub Jakarta',
                'total_value' => 350000,
            ])
            ->assertJsonFragment([
                'warehouse_id' => $warehouse2->id,
                'warehouse_name' => 'Hub Surabaya',
                'total_value' => 100000,
            ]);
    }
}
