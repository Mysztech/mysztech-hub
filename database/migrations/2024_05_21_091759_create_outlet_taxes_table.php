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
        Schema::create('outlet_taxes', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('(UUID())'));
            $table->foreignUlid('tax_id')->nullable()->constrained()->onDelete('cascade')->onUpdate('cascade')->comment('Foreign Key (pivot table)');
            $table->foreignUlid('outlet_id')->nullable()->constrained()->onDelete('cascade')->onUpdate('cascade')->comment('Foreign Key (pivot table)');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('outlet_taxes');
    }
};
