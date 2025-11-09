<?php

use App\Enums\CashManagementTypeEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('cash_managements', function (Blueprint $table) {
            $table->enum('type', CashManagementTypeEnum::toValues())->nullable()->comment('1. Pay In 
            2. Pay Out');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cash_managements', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};
