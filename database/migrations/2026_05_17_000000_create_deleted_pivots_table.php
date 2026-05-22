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
        Schema::create('deleted_pivots', function (Blueprint $table) {
            $table->id();
            $table->string('pivot_table', 100);
            $table->string('parent_model', 100);
            $table->string('parent_key', 40);
            $table->string('related_model', 100);
            $table->string('related_key', 40);
            $table->json('pivot_values')->nullable();
            $table->timestamps();

            $table->index(['pivot_table', 'parent_key', 'related_key']);
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deleted_pivots');
    }
};
