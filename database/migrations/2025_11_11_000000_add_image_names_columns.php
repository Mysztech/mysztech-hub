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
        Schema::table('slideshows', function (Blueprint $table) {
            $table->json('image_names')->nullable()->after('images');
        });

        Schema::table('receipt_settings', function (Blueprint $table) {
            $table->string('emailed_logo_name')->nullable()->after('emailed_logo');
            $table->string('printed_logo_name')->nullable()->after('printed_logo');
        });

        Schema::table('item_representations', function (Blueprint $table) {
            $table->string('image_name')->nullable()->after('id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('slideshows', function (Blueprint $table) {
            $table->dropColumn('image_names');
        });

        Schema::table('receipt_settings', function (Blueprint $table) {
            $table->dropColumn(['emailed_logo_name', 'printed_logo_name']);
        });

        Schema::table('item_representations', function (Blueprint $table) {
            $table->dropColumn('image_name');
        });
    }
};
