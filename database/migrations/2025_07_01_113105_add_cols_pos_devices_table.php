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
        Schema::table('pos_devices', function (Blueprint $table) {
            $table->integer('next_order_number')->default(1)->after('next_rn_receipt')->comment('Next order number for the shift');
        });

        Schema::table('shifts', function (Blueprint $table) {
            $table->dropColumn('next_order_number');
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropColumn('modifier_json');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pos_devices', function (Blueprint $table) {
            $table->dropColumn('next_order_number');
        });

        Schema::table('shifts', function (Blueprint $table) {
            $table->integer('next_order_number')->default(1)->after('short_cash')->comment('Next order number for the shift');
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->json('modifier_json')->nullable();
        });
    }
};
