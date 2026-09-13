<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('online_ordering_settings', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('outlet_id')->unique()->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('slug')->unique();
            $table->boolean('is_enabled')->default(false);
            $table->boolean('accepting_orders')->default(false);
            $table->json('fulfillment_modes')->nullable();
            $table->decimal('minimum_order_amount', 12, 3)->default(0);
            $table->unsignedBigInteger('next_order_number')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('online_ordering_settings');
    }
};
