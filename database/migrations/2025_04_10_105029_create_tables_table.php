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
        Schema::create('tables', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('table_section_id')->nullable()->constrained()->onDelete('cascade')->onUpdate('cascade');
            $table->double('left')->nullable();
            $table->double('top')->nullable();
            $table->float('left_percent')->nullable()->default(0);
            $table->float('top_percent')->nullable()->default(0);
            $table->string('name')->nullable();
            $table->string('type')->nullable();
            $table->integer('status')->nullable();
            $table->foreignUlid('staff_id')->nullable()->constrained()->onDelete('cascade')->onUpdate('cascade');
            $table->foreignUlid('customer_id')->nullable()->constrained()->onDelete('cascade')->onUpdate('cascade');
            $table->foreignUlid('sale_id')->nullable()->constrained()->onDelete('cascade')->onUpdate('cascade');
            $table->foreignUlid('predefined_order_id')->nullable()->constrained()->onDelete('cascade')->onUpdate('cascade');
            $table->foreignUlid('outlet_id')->nullable()->constrained()->onDelete('cascade')->onUpdate('cascade');
            $table->integer('seats')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tables');
    }
};
