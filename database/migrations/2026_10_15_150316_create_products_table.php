<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The catalogue of items the shop sells.
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            // SKU is the internal stock code and must be unique.
            $table->string('sku')->unique();
            $table->string('name');
            $table->text('description')->nullable();

            // Deleting a category or supplier must not delete the product;
            // the product simply loses that link (nullOnDelete). MySQL creates
            // the supporting index for these foreign keys automatically.
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();

            $table->decimal('buying_price', 10, 2);
            $table->decimal('selling_price', 10, 2);
            $table->integer('stock_quantity')->default(0);
            // Below or equal to this, the product shows as "low stock".
            $table->integer('reorder_level')->default(5);
            // Optional scanned barcode. Unique, but many products have none
            // (MySQL and SQLite both allow repeated NULLs in a unique index).
            $table->string('barcode')->nullable()->unique();
            $table->string('image_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            // Products are never truly deleted, only archived.
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
