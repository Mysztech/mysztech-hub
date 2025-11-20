<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sale_modifiers', function (Blueprint $table) {
            $table->integer('sale_modifier_option_count')->default(0)->after('modifier_id');
        });
    }

    public function down(): void
    {
        Schema::table('sale_modifiers', function (Blueprint $table) {
            $table->dropColumn('sale_modifier_option_count');
        });
    }
};
