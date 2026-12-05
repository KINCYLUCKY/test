<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The header record of every sale made at the till.
     */
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->unique();

            // Walk-in customers are allowed, so the customer is optional.
            // If a customer is ever removed, keep the sale for the books.
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            // The member of staff who served the sale. Restricted so the
            // financial records outlive the user account.
            $table->foreignId('user_id')->constrained()->restrictOnDelete();

            $table->decimal('subtotal', 10, 2);
            $table->decimal('discount', 10, 2)->default(0);
            $table->decimal('vat_amount', 10, 2)->default(0);
            $table->decimal('total', 10, 2);
            $table->enum('payment_method', ['cash', 'mpesa', 'credit']);
            $table->decimal('amount_paid', 10, 2);
            $table->decimal('change_given', 10, 2)->default(0);
            $table->enum('status', ['completed', 'pending', 'cancelled'])->default('completed');
            $table->text('notes')->nullable();
            $table->timestamps();

            // "Today's sales" and the daily sales report filter on this column,
            // so it is worth its own index as the table grows.
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
