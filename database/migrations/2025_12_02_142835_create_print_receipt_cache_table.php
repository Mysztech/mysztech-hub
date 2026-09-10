<?php

use App\Enums\PrintReceiptCacheStatusEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('print_receipt_cache', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->uuid('sale_id')->nullable();
            $table->uuid('outlet_id')->nullable();
            $table->uuid('shift_id')->nullable();

            $table->string('print_type')->nullable();
            $table->integer('order_number')->nullable();
            $table->string('table_number')->nullable();
            $table->string('paper_width')->nullable();

            $table->json('print_data')->nullable();

            $table->uuid('department_printer_id')->nullable();
            $table->uuid('printer_setting_id')->nullable();

            // ENUM: 1 = success, 2 = pending, 3 = failed
            $table->enum('status', PrintReceiptCacheStatusEnum::toValues())
                ->nullable()
                ->comment('1 = Success, 2 = Pending, 3 = Failed');

            $table->integer('printed_attempts')->default(0);
            $table->text('last_error')->nullable();

            $table->timestamp('created_at')->nullable();
            $table->timestamp('printed_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
    }


    public function down(): void
    {
        Schema::dropIfExists('print_receipt_cache');
    }
};
