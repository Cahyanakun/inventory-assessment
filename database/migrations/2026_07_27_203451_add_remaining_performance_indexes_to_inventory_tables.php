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
        Schema::table('product_warehouse', function (Blueprint $table) {
            $table->index(['warehouse_id', 'product_id', 'quantity_on_hand'], 'idx_pw_wh_prod_qty');
        });

        Schema::table('warehouses', function (Blueprint $table) {
            $table->index('is_active', 'idx_warehouses_is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_warehouse', function (Blueprint $table) {
            $table->dropIndex('idx_pw_wh_prod_qty');
        });

        Schema::table('warehouses', function (Blueprint $table) {
            $table->dropIndex('idx_warehouses_is_active');
        });
    }
};
