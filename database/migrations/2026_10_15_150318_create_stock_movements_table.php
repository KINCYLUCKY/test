<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * An audit trail of every change to a product's stock level.
     */
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            // A movement has no meaning without its product, so it is removed
            // with the product (cascadeOnDelete).
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['in', 'out', 'adjustment', 'sale', 'return']);
            $table->integer('quantity');
            $table->string('reason')->nullable();
            // The staff member who recorded it. Restricted, not cascaded, so
            // deleting a user can never erase the stock history.
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            // Free-text link to whatever caused it, e.g. an invoice number.
            $table->string('reference')->nullable();
            $table->timestamps();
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
