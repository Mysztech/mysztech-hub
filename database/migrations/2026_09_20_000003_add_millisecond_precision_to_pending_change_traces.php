<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A sync request writes many traces within the same second, so whole
     * seconds cannot show what happened first. Milliseconds can (the trace id
     * still breaks any remaining tie). Existing rows keep their whole seconds.
     */
    public function up(): void
    {
        Schema::table('pending_change_traces', function (Blueprint $table) {
            $table->timestamp('created_at', 3)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('pending_change_traces', function (Blueprint $table) {
            $table->timestamp('created_at', 0)->nullable()->change();
        });
    }
};
