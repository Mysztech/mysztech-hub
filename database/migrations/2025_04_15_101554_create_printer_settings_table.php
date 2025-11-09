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
        Schema::create('printer_settings', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name');
            $table->string('model');
            $table->string('interface');
            $table->string('identifier_address');
            $table->string('paper_width');
            $table->boolean('print_receipt_bills')->default(false);
            $table->boolean('print_orders')->default(false);
            $table->boolean('automatically_print_receipt')->default(false);
            $table->json('categories')->nullable();
            $table->json('department_printer_json')->nullable();
            $table->foreignUlid('outlet_id')->nullable()->constrained()->onDelete('cascade')->onUpdate('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('printer_settings');
    }
};
