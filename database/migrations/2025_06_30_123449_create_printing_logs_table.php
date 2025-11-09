<?php

use App\Enums\PrinterInterfaceEnum;
use App\Enums\PrintingLogStatusEnum;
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
        Schema::create('printing_logs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('printer_name')->nullable();
            $table->string('printer_model')->nullable();
            $table->string('printer_ip')->nullable();
            $table->string('pos_device_id')->nullable();
            $table->string('pos_device_name')->nullable();
            $table->longText('reason')->nullable();
            $table->string('staff_name')->nullable();
            $table->foreignUlid('shift_id')->nullable()->constrained();
            $table->datetime('shift_start_at')->nullable();
            $table->enum('status', PrintingLogStatusEnum::toValues())->nullable()->comment('1. Success
            2. Failed');
            $table->enum('printer_interface', PrinterInterfaceEnum::toValues())->nullable();
            $table->foreignUlid('company_id')->nullable()->constrained();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('printing_logs');
    }
};
