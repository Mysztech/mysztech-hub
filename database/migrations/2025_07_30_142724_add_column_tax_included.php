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
        Schema::table('receipt_items', function (Blueprint $table) {
            $table->decimal('tax_included_after_discount')->default(0)->after('taxes');
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->decimal('tax_included_after_discount')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('receipt_items', function (Blueprint $table) {
            $table->dropColumn('tax_included_after_discount');
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropColumn('tax_included_after_discount');
        });
    }
};
