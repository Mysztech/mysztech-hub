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
        Schema::table('online_ordering_settings', function (Blueprint $table) {
            $table->string('qr_payment_image')->nullable()->after('items');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('online_ordering_settings', function (Blueprint $table) {
            $table->dropColumn('qr_payment_image');
        });
    }
};
