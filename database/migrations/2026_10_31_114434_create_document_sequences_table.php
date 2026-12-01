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
        Schema::create('document_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('document_type', 40);            // purchase_order, goods_receipt, sale, transfer ...
            $table->foreignId('branch_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('prefix', 10);
            $table->unsignedSmallInteger('year')->nullable(); // null = never resets
            $table->unsignedBigInteger('last_number')->default(0);
            $table->unsignedTinyInteger('padding')->default(6);
            $table->timestamps();

            $table->unique(['document_type', 'branch_id', 'year']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_sequences');
    }
};
