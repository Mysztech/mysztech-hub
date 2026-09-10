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

        // Populate variants_enabled based on existing variant_option_json data.
        // Cast to text before comparing: PostgreSQL's json type has no equality
        // operator, and its boolean column will not accept the integer 1.
        DB::statement("
            UPDATE items
            SET variants_enabled = true
            WHERE variant_option_json IS NOT NULL
              AND variant_option_json::text NOT IN ('null', '[]')
        ");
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
