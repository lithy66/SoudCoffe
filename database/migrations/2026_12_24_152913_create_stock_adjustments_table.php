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
        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->id();
            $table->string('adjustment_number', 30)->unique();
            $table->foreignId('warehouse_id');
            $table->enum('type', ['count', 'damage', 'expiry', 'correction']);
            $table->enum('status', ['pending', 'approved', 'applied', 'cancelled'])->default('pending');
            $table->foreignId('requested_by');
            $table->foreignId('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('applied_by')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->text('notes');
            $table->softDeletes();

            $table->index(['warehouse_id', 'status']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_adjustments');
    }
};
