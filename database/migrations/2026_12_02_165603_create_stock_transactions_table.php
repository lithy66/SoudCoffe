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
        Schema::create('stock_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_number', 30)->unique();
            $table->foreignId('warehouse_id');
            $table->foreignId('material_id');
            $table->foreignId('batch_id')->nullable()->index();
            $table->enum('transaction_type', [
                'purchase_in', 'transfer_out', 'transfer_in',
                'adjustment', 'return', 'wastage', 'opening_balance',
            ]);
            $table->decimal('quantity', 15, 3);
            $table->enum('direction', ['in', 'out']);
            $table->decimal('unit_cost', 10, 4)->default(0);
            $table->string('reference_type', 50)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->foreignId('from_warehouse_id')->nullable();
            $table->foreignId('to_warehouse_id')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('performed_by');
            $table->foreignId('approved_by')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['warehouse_id', 'material_id', 'created_at']);
            $table->index(['reference_type', 'reference_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_transactions');
    }
};
