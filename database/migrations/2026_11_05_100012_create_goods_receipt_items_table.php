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
        Schema::create('goods_receipt_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('goods_receipt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('purchase_order_item_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_variant_id')->constrained();
            $table->unsignedInteger('quantity_received');             // physically arrived
            $table->unsignedInteger('quantity_accepted');             // goes to sellable stock
            $table->unsignedInteger('quantity_damaged')->default(0);  // rejected / damaged
            $table->unsignedInteger('quantity_short')->default(0);    // ordered but did not arrive
            $table->decimal('unit_cost', 12, 4);
            $table->string('note')->nullable();
            $table->timestamps();

            // app rule: quantity_received = quantity_accepted + quantity_damaged
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('goods_receipt_items');
    }
};
