<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->boolean('variants_enabled')->default(false)->after('variant_option_json');
        });

        // Populate variants_enabled based on existing variant_option_json data
        DB::statement("UPDATE items SET variants_enabled = 1 WHERE variant_option_json IS NOT NULL AND variant_option_json != 'null' AND variant_option_json != '[]'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn('variants_enabled');
        });
    }
};
