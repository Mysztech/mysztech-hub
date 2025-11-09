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
            $table->string('code')->nullable()->comment("Pos's unique code")->after('name');
            $table->integer('next_rn_receipt')->default(1)->comment("Next receipt number")->after('code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pos_devices', function (Blueprint $table) {
            $table->dropColumn('code');
            $table->dropColumn('next_rn_receipt');
        });
    }
};
