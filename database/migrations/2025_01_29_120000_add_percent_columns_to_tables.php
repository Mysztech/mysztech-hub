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
        if (! Schema::hasTable('tables')) {
            return;
        }

        Schema::table('tables', function (Blueprint $table) {
            $table->float('left_percent')->nullable()->default(0);
            $table->float('top_percent')->nullable()->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('tables')) {
            return;
        }

        Schema::table('tables', function (Blueprint $table) {
            $table->dropColumn(['left_percent', 'top_percent']);
        });
    }
};
