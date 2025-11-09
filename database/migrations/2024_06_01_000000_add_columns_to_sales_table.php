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
        Schema::table('sales', function (Blueprint $table) {
            // Add missing columns
            $table->foreignUlid('table_id')->nullable()->comment('Table id')->after('staff_id');
            $table->string('table_name')->nullable()->comment('Table name')->after('table_id');
            $table->integer('running_number')->nullable()->comment('Running number')->after('table_name');
            $table->timestamp('charged_at')->nullable()->comment('When the sale was charged')->after('running_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn([
                'table_id',
                'table_name',
                'running_number',
                'charged_at',
            ]);
        });
    }
};
