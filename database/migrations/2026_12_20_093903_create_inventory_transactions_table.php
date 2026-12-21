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
        Schema::create('inventory_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('type', 16);
            $table->foreignId('user_id')->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('supplier_id')->nullable()->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('customer_id')->nullable()->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->uuid('request_key');
            $table->char('request_hash', 64);
            $table->decimal('total', 16, 2);
            $table->date('document_date');
            $table->text('notes')->nullable();
            $table->dateTime('posted_at', 6);
            $table->unique(['user_id', 'request_key']);
            $table->index(['type', 'posted_at', 'id']);
            $table->index(['type', 'document_date', 'id']);
        });
        DB::statement("ALTER TABLE inventory_transactions ADD CONSTRAINT inventory_transactions_valid CHECK (
(type = 'purchase' AND supplier_id IS NOT NULL AND customer_id IS NULL AND total >= 0)
OR (type = 'sale' AND supplier_id IS NULL AND total > 0)
)");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventory_transactions');
    }
};
