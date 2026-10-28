<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kitchen_displays', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulid('outlet_id')->index();
            $table->ulid('pos_device_id')->index();
            $table->foreignId('paired_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('device_id')->unique();
            $table->string('name');
            $table->string('host', 255);
            $table->unsignedSmallInteger('port')->default(8080);
            // DepartmentPrinter IDs. Keeping this JSON makes a display capable of serving multiple stations.
            $table->json('department_ids');
            $table->string('pairing_status')->default('pending')->index();
            $table->string('pairing_nonce_hash', 64);
            $table->string('pairing_code_hash');
            $table->timestamp('pairing_expires_at')->index();
            $table->timestamp('paired_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->json('capabilities')->nullable();
            $table->timestamps();
        });

        Schema::create('kitchen_display_tokens', function (Blueprint $table): void {
            $table->id();
            $table->ulid('kitchen_display_id')->index();
            $table->foreignId('personal_access_token_id')->nullable()->constrained('personal_access_tokens')->nullOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('revoked_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('kitchen_tickets', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulid('kitchen_display_id')->index();
            $table->ulid('sale_id')->index();
            $table->ulid('department_id')->index();
            $table->unsignedInteger('revision');
            $table->string('payload_hash', 64);
            $table->json('payload');
            $table->string('status')->default('queued')->index();
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamp('preparing_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('served_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();

            $table->unique(['kitchen_display_id', 'sale_id', 'department_id', 'revision'], 'kitchen_tickets_display_sale_department_revision_unique');
        });

        Schema::create('kitchen_ticket_events', function (Blueprint $table): void {
            $table->id();
            $table->ulid('kitchen_ticket_id')->index();
            $table->string('event');
            $table->string('from_status')->nullable();
            $table->string('to_status')->nullable();
            $table->json('metadata')->nullable();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kitchen_ticket_events');
        Schema::dropIfExists('kitchen_tickets');
        Schema::dropIfExists('kitchen_display_tokens');
        Schema::dropIfExists('kitchen_displays');
    }
};
