<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Production has long run with duplicate placeholder phone numbers on
 * customers (00000000000, 123, ...) — the MySQL unique index was dropped by
 * hand and never captured in a migration. 2025_11_15_180528 only covered
 * users.phone_no. PostgreSQL re-enforces the still-declared unique index on
 * a fresh schema, which blocks the data copy; drop it here to match reality.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasIndex('customers', 'customers_phone_no_unique')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->dropUnique(['phone_no']);
            });
        }
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->unique('phone_no');
        });
    }
};
