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
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_variant_id')->constrained();
            $table->foreignId('warehouse_id')->constrained();
            $table->string('type', 30); // purchase_receipt, supplier_return, transfer_out, transfer_in, sale,
            // sale_return, stocktake_adjustment, damage, manual_adjustment, opening_balance
            $table->integer('quantity');                      // signed: + in, - out
            $table->integer('balance_after');                 // on_hand after this movement
            $table->decimal('unit_cost', 12, 4)->nullable();  // cost at time of movement
            $table->nullableMorphs('reference');              // source document (receipt, sale, transfer ...)
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('note')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['product_variant_id', 'warehouse_id', 'occurred_at']);
            $table->index('type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
