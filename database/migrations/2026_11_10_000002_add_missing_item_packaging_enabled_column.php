<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('items', 'packaging_enabled')) {
            Schema::table('items', function (Blueprint $table) {
                $table->boolean('packaging_enabled')->default(false);
            });
        }
    }

    public function down(): void
    {
        // The original packaging migration owns this column.
    }
};
