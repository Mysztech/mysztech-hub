<?php

use App\Enums\PaymentTypeCategoryEnum;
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
        Schema::create('payment_types', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name')->comment('Payment type name');
            $table->enum('payment_type_category', PaymentTypeCategoryEnum::toValues())->default(PaymentTypeCategoryEnum::Card()->value);
            $table->boolean('auto_rounding')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_types');
    }
};
