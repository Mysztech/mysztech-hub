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
        Schema::table('reports', function (Blueprint $table) {
            // The query behind a data export, captured when the button was clicked, so the
            // background job (which has no session) and "Regenerate" can replay it exactly.
            $table->longText('payload')->nullable()->after('filters');
            // Data exports are written as XLSX (path) and CSV (csv_path), as Filament's exports were.
            $table->string('csv_path')->nullable()->after('path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropColumn(['payload', 'csv_path']);
        });
    }
};
