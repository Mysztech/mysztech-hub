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
        Schema::table('item_modifier', function (Blueprint $table) {
            $table->unsignedSmallInteger('required_num')->nullable()->after('modifier_id');
        });

        // Remove the old column from items table if it exists
        if (Schema::hasColumn('items', 'required_modifier_num')) {
            Schema::table('items', function (Blueprint $table) {
                $table->dropColumn('required_modifier_num');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('item_modifier', function (Blueprint $table) {
            $table->dropColumn('required_num');
        });

        Schema::table('items', function (Blueprint $table) {
            $table->unsignedSmallInteger('required_modifier_num')->nullable();
        });
    }
};
