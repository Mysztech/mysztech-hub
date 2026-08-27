<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('receipts', function (Blueprint $table): void {
            $table->index(
                ['outlet_id', 'created_at', 'receipt_status'],
                'receipts_outlet_created_status_index',
            );
        });
    }

    public function down(): void
    {
        Schema::table('receipts', function (Blueprint $table): void {
            $table->dropIndex('receipts_outlet_created_status_index');
        });
    }
};
