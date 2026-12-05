<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * People who buy from the shop, including credit customers.
     */
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            // Phone is the unique identifier used at the till.
            $table->string('phone')->unique();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            // Running total the customer owes across all debts.
            $table->decimal('credit_balance', 10, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
            // Customers are archived, not destroyed, to keep their sales history.
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
