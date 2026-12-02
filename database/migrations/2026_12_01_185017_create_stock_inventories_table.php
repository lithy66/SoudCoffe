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
        Schema::create('stock_inventories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id');
            $table->foreignId('material_id')->index();
            $table->decimal('total_quantity', 15,3)->default(0);
            $table->decimal('actual_quantity', 15,3)->default(0);
            $table->decimal('reserved_quantity', 15,3)->default(0);
            $table->decimal('average_cost', 10,4)->default(0);
            $table->timestamp('last_received_at')->nullable();
            $table->timestamp('last_issued_at')->nullable();
            $table->timestamps();

            $table->unique(['warehouse_id', 'material_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_inventories');
    }
};
