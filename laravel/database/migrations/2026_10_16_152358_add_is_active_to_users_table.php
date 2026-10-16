<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A switch to close a staff account without deleting it.
     *
     * The shopkeeper keeps the person's name on old receipts, but the account
     * can no longer be signed into once it is switched off.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Existing accounts stay usable.
            $table->boolean('is_active')->default(true)->after('role');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
    }
};
