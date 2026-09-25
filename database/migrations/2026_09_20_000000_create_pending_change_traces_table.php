<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row per change a POS device pushed through PendingChangesService, so
     * repeated deletes / stale updates for the same record can be traced back
     * to the batch, device and outcome that produced them.
     */
    public function up(): void
    {
        Schema::create('pending_change_traces', function (Blueprint $table) {
            $table->ulid('id')->primary();

            // One id per processPendingChanges() request; groups its changes.
            $table->ulid('batch_id')->index();

            // The client's own id for the change. The same change_id showing
            // up in several batches means the device re-sent it.
            $table->string('change_id')->nullable()->index();

            $table->string('model_name');
            $table->string('model_id');
            $table->string('operation', 20);
            $table->string('outcome', 40);
            $table->text('detail')->nullable();
            $table->json('meta')->nullable();

            $table->string('company_id')->nullable();
            $table->string('user_id')->nullable();
            $table->string('token_id')->nullable();
            $table->string('token_name')->nullable();
            $table->string('pos_device_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();

            $table->timestamp('created_at')->nullable()->index();

            $table->index(['model_name', 'model_id', 'operation'], 'pending_change_traces_record_index');
            $table->index('outcome');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pending_change_traces');
    }
};
