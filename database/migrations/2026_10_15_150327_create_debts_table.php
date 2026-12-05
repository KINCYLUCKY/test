<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Money owed to the shop by credit customers.
     */
    public function up(): void
    {
        Schema::create('debts', function (Blueprint $table) {
            $table->id();
            // A debt belongs to a customer, so it is removed with them.
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            // The credit sale that created the debt. If the sale is removed,
            // keep the debt so the customer still owes the money.
            $table->foreignId('sale_id')->nullable()->constrained()->nullOnDelete();

            $table->decimal('original_amount', 10, 2);
            $table->decimal('amount_paid', 10, 2)->default(0);
            $table->decimal('balance', 10, 2);
            $table->date('due_date')->nullable();
            $table->enum('status', ['unpaid', 'partial', 'paid'])->default('unpaid');
            $table->timestamps();

            // The debtors aging report filters on status and sorts by due
            // date, so those two columns share a composite index.
            $table->index(['status', 'due_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('debts');
    }
};
