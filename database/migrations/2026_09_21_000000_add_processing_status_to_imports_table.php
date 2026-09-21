<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('imports', function (Blueprint $table) {
            // pending, processing, completed, failed, cancelled
            $table->string('processing_status')->default('pending')->after('importer');
            $table->timestamp('processed_at')->nullable()->after('completed_at');
        });

        // Imports that ran before this column existed were synchronous: they either
        // finished (completed_at set) or crashed. Without this they would all read
        // 'pending' and block the "active import" check forever.
        DB::table('imports')->whereNotNull('completed_at')->update(['processing_status' => 'completed']);
        DB::table('imports')->whereNull('completed_at')->update(['processing_status' => 'failed']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('imports', function (Blueprint $table) {
            $table->dropColumn(['processing_status', 'processed_at']);
        });
    }
};
