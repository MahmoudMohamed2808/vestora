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
        Schema::create('stocktake_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stocktake_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->constrained();
            $table->integer('system_quantity');               // snapshot when counting started
            $table->integer('counted_quantity')->nullable();
            $table->integer('variance')->nullable();          // counted - system
            $table->decimal('variance_value', 12, 2)->nullable(); // variance * average_cost
            $table->string('reason')->nullable();             // required on approval if variance != 0
            $table->foreignId('counted_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->unique(['stocktake_id', 'product_variant_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stocktake_items');
    }
};
