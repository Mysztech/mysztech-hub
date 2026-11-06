<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('modifier_options', function (Blueprint $table) {
            $table->foreignUlid('item_id')
                ->nullable()
                ->after('modifier_id')
                ->constrained('items')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('modifier_options', function (Blueprint $table) {
            $table->dropConstrainedForeignId('item_id');
        });
    }
};
