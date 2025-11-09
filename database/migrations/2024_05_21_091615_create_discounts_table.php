<?php

use App\Enums\DiscountOptionEnum;
use App\Enums\DiscountTypeEnum;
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
        Schema::create('discounts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name')->comment('Discount name');
            $table->enum('type', DiscountTypeEnum::toValues())->default(DiscountTypeEnum::Percentage()->value)->comment('1. percentage 
            2. amount');
            $table->enum('option', DiscountOptionEnum::toValues())->default(DiscountOptionEnum::ToWholeOrder()->value);
            $table->decimal('value', places: 2, total: 8)->comment('Discount value');
            $table->timestamp('valid_from')->nullable();
            $table->timestamp('valid_to')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('discounts');
    }
};
