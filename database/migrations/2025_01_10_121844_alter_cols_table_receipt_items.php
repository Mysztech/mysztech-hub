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
            $table->longText('modifiers')->nullable()->change();
            $table->longText('variants')->nullable()->change();
            $table->longText('discounts')->nullable()->change();
            $table->longText('taxes')->nullable()->change();
            $table->decimal('cost')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
