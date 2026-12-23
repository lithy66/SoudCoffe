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
        Schema::create('stock_transfer_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_transfer_id')->index();
            $table->foreignId('material_id')->index();
            $table->decimal('requested_quantity', 10, 3);
            $table->decimal('dispatched_quantity', 10, 3)->default(0);
            $table->decimal('received_quantity', 10, 3)->default(0);
            $table->decimal('unit_cost', 10, 2)->default(0);


            $table->enum('variance_reason', [
                'damaged', 'lost_in_transit', 'sender_shortage', 'counting_error', 'other',
            ])->nullable();
            $table->text('variance_notes')->nullable();
            $table->enum('variance_status', ['none', 'pending', 'accepted_loss', 'returned_to_source', 'charged_to_receiver'])->default('none')->index();
            $table->foreignId('variance_resolved_by')->nullable();
            $table->timestamp('variance_resolved_at')->nullable();

            $table->text('notes')->nullable();
            $table->timestamps();

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_transfer_items');
    }
};
