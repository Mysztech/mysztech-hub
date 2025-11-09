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
        Schema::create('timecards', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('staff_id')->nullable()->constrained()->onDelete('cascade')->onUpdate('cascade')->comment('Staff id');
            $table->foreignUlid('outlet_id')->nullable()->constrained()->onDelete('cascade')->onUpdate('cascade')->comment('Outlet id');
            $table->foreignUlid('shift_id')->nullable()->constrained()->onDelete('cascade')->onUpdate('cascade')->comment('Shift id');
            $table->timestamp('clock_in')->nullable()->comment('Time the user / employee starts their shift');
            $table->timestamp('clock_out')->nullable()->comment('Time the user / employee ends their shift');
            $table->float('total_hour')->nullable()->comment('Total working hour');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('timecards');
    }
};
