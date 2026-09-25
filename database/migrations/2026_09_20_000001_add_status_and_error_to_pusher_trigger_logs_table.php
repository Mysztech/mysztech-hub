<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Until now a pusher_trigger_logs row only meant "an event was fired". A
     * push that then failed (Reverb 413, connection refused, bad credentials)
     * left no row at all, because Laravel broadcasts before it runs listeners.
     * Failed pushes are now recorded too, so rows need a status and the error.
     */
    public function up(): void
    {
        Schema::table('pusher_trigger_logs', function (Blueprint $table) {
            // triggered | failed | no_channels
            $table->string('status', 20)->default('triggered')->index()->after('category');
            $table->string('error_class')->nullable()->after('status');
            $table->text('error_message')->nullable()->after('error_class');
            $table->unsignedInteger('payload_bytes')->nullable()->after('error_message');
        });
    }

    public function down(): void
    {
        Schema::table('pusher_trigger_logs', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropColumn(['status', 'error_class', 'error_message', 'payload_bytes']);
        });
    }
};
