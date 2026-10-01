<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->unsignedInteger('outlet_limit')
                ->nullable()
                ->comment('Maximum outlets allowed for this company; null means unlimited');
            $table->unsignedInteger('pos_device_limit')
                ->nullable()
                ->comment('Maximum POS devices across all company outlets; null means unlimited');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn(['outlet_limit', 'pos_device_limit']);
        });
    }
};
