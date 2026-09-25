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
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->ulid('company_id')->index();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            // generating, completed, failed
            $table->string('status')->default('generating');
            $table->string('filename')->nullable();
            // The generated file lives on this disk at this path (a bucket in production).
            $table->string('disk')->nullable();
            $table->string('path')->nullable();
            // What the report was generated with, so it can be regenerated the same way.
            $table->json('filters')->nullable();
            $table->unsignedInteger('total_rows')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'type', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
