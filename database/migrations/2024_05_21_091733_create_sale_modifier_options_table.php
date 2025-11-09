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
        Schema::create('sale_modifier_options', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('(UUID())'));
            $table->foreignUlid('sale_modifier_id')->nullable()->constrained()->onDelete('cascade')->onUpdate('cascade')->comment('Sale modifier id');
            $table->foreignUlid('modifier_option_id')->nullable()->constrained()->onDelete('cascade')->onUpdate('cascade')->comment('Modifier Option id');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sale_modifier_options');
    }
};
