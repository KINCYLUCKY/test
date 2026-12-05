<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The individual products on a sale.
     */
    public function up(): void
    {
        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            // Line items are owned by their sale, so they go with it.
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            // Restricted: a product with sales history must not be hard
            // deleted. The snapshot columns below keep the receipt readable
            // even if the product is later renamed or archived.
            $table->foreignId('product_id')->constrained()->restrictOnDelete();

            $table->string('product_name');
            $table->integer('quantity');
            $table->decimal('unit_price', 10, 2);
            // Snapshot of the cost at sale time, used for profit reports.
            $table->decimal('buying_price', 10, 2);
            $table->decimal('subtotal', 10, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sale_items');
    }
};
