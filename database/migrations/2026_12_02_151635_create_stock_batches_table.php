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
        Schema::create('stock_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id');
            $table->foreignId('material_id');
            $table->string('batch_number', 50);
            $table->foreignId('supplier_id')->nullable()->index();
            $table->date('received_date');
            $table->date('expiry_date')->nullable();
            $table->decimal('initial_quantity', 15, 3);
            $table->decimal('remaining_quantity', 15, 3);
            $table->decimal('unit_cost', 10, 4);
            $table->enum('status', ['active', 'consumed', 'expired', 'returned'])->default('active');
            $table->timestamps();

            $table->unique(['warehouse_id', 'material_id', 'batch_number']);
            $table->index(['warehouse_id', 'material_id', 'expiry_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_batches');
    }
};
