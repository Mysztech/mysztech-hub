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
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            // Notifiables are App\Models\User, whose id is a bigint — not a
            // UUID. MySQL's char(36) hid the mismatch; PostgreSQL's uuid type
            // rejects values like "1".
            $table->morphs('notifiable');
            // Filament queries this with the JSON operator (data->>'format'),
            // which PostgreSQL only defines for json/jsonb. MySQL cast text
            // implicitly, so a text column worked there.
            $table->json('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
