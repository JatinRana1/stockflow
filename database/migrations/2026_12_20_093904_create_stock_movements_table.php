<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_transaction_id')->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('product_id')->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->string('product_name', 160);
            $table->string('sku', 64);
            $table->integer('quantity_delta');
            $table->decimal('unit_price', 12, 2);
            $table->unsignedInteger('balance_before');
            $table->unsignedInteger('balance_after');
            $table->unique(['inventory_transaction_id', 'product_id'], 'movement_document_product_unique');
            $table->index(['product_id', 'id']);
        });
        DB::statement('ALTER TABLE stock_movements ADD CONSTRAINT stock_movements_valid CHECK (
unit_price >= 0 AND quantity_delta <> 0 AND
CAST(balance_after AS SIGNED) - CAST(balance_before AS SIGNED) = quantity_delta
)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
