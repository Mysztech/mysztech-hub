<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('online_order_events', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('online_order_id')->constrained()->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('event');
            $table->string('from_status')->nullable();
            $table->string('to_status')->nullable();
            $table->string('actor_type')->default('customer');
            $table->foreignUlid('actor_id')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['online_order_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('online_order_events');
    }
};
