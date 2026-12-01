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
        Schema::create('stock_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_variant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $table->integer('on_hand')->default(0);          // physically present and sellable condition
            $table->integer('reserved')->default(0);         // held for online orders
            $table->integer('damaged')->default(0);          // present but not sellable
            $table->timestamp('last_counted_at')->nullable();
            $table->timestamps();

            // available_to_sell = on_hand - reserved   (computed in code, never stored)
            $table->unique(['product_variant_id', 'warehouse_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_levels');
    }
};
