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
        Schema::table('sale_items', function (Blueprint $table) {
            $table->integer('sale_modifier_count')->nullable()->change();
        });

        Schema::table('sale_modifiers', function (Blueprint $table) {
            $table->integer('sale_modifier_option_count')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sale_items', function (Blueprint $table) {
            $table->integer('sale_modifier_count')->nullable(false)->default(0)->change();
        });

        Schema::table('sale_modifiers', function (Blueprint $table) {
            $table->integer('sale_modifier_option_count')->nullable(false)->default(0)->change();
        });
    }
};
