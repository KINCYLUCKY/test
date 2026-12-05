<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Part-payments made against a debt.
     */
    public function up(): void
    {
        Schema::create('debt_payments', function (Blueprint $table) {
            $table->id();
            // A payment only exists for its debt, so it goes with it.
            $table->foreignId('debt_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            // A debt is settled with real money, so "credit" is not an
            // option here — only cash and M-Pesa.
            $table->enum('payment_method', ['cash', 'mpesa']);
            // The staff member who received the payment.
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('debt_payments');
    }
};
