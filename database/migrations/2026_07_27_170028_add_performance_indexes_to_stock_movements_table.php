<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            // Add new optimized indexes first so foreign keys are satisfied
            $table->index(['warehouse_id', 'created_at'], 'idx_sm_warehouse_created');
            $table->index(['product_id', 'movement_type', 'quantity'], 'idx_sm_product_type_qty');
            $table->index('reference_number', 'idx_sm_reference');
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            // Drop old warehouse index safely
            $existingIndexes = collect(Schema::getIndexes('stock_movements'))->pluck('name')->toArray();
            
            if (in_array('stock_movements_warehouse_id_idx', $existingIndexes)) {
                $table->dropIndex('stock_movements_warehouse_id_idx');
            }
            if (in_array('stock_movements_warehouse_id_index', $existingIndexes)) {
                $table->dropIndex('stock_movements_warehouse_id_index');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            // FIRST, recreate the single-column index to satisfy foreign key constraint
            $table->index('warehouse_id', 'stock_movements_warehouse_id_index');
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            // SECOND, safely drop the three optimization indexes
            $table->dropIndex('idx_sm_warehouse_created');
            $table->dropIndex('idx_sm_product_type_qty');
            $table->dropIndex('idx_sm_reference');
        });
    }
};
