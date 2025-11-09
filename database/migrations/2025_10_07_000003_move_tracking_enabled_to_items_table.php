<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Add tracking_enabled to items table
        Schema::table('items', function (Blueprint $table) {
            $table->boolean('tracking_enabled')->default(false)->after('cost');
        });

        // Remove tracking_enabled from inventories table
        Schema::table('inventories', function (Blueprint $table) {
            $table->dropColumn('tracking_enabled');
        });
    }

    public function down(): void
    {
        // Add tracking_enabled back to inventories table
        Schema::table('inventories', function (Blueprint $table) {
            $table->boolean('tracking_enabled')->default(true)->after('last_cost');
        });

        // Remove tracking_enabled from items table
        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn('tracking_enabled');
        });
    }
};