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
        Schema::create('pusher_trigger_logs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('event_class');
            $table->string('event_name')->index();
            $table->string('category')->index();
            $table->json('channels');
            $table->json('payload')->nullable();
            $table->char('payload_hash', 64)->index();
            $table->boolean('is_duplicate')->default(false)->index();
            $table->ulid('duplicate_of_id')->nullable()->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pusher_trigger_logs');
    }
};
