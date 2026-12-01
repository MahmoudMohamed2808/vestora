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
        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('color_id')->constrained();
            $table->foreignId('size_id')->constrained();
            $table->string('sku', 60)->unique();            // TS100-BLK-M
            $table->decimal('price', 12, 2)->nullable();    // null = use products.default_price
            $table->decimal('average_cost', 12, 4)->default(0); // company-wide moving weighted average
            $table->decimal('last_purchase_cost', 12, 4)->nullable();
            $table->unsignedInteger('reorder_level')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['product_id', 'color_id', 'size_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_variants');
    }
};
