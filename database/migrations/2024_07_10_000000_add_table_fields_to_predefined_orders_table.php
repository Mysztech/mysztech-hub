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
        Schema::table('predefined_orders', function (Blueprint $table) {
            $table->string('table_id')->nullable()->after('order_column')->comment('Table ID');
            $table->string('table_name')->nullable()->after('table_id')->comment('Table Name');
            $table->boolean('is_custom')->default(false)->after('table_name')->comment('Is Custom Order');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('predefined_orders', function (Blueprint $table) {
            $table->dropColumn(['table_id', 'table_name', 'is_custom']);
        });
    }
};
