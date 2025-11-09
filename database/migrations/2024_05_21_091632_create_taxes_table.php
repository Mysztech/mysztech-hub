<?php

use App\Enums\TaxOptionEnum;
use App\Enums\TaxTypeEnum;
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
        Schema::create('taxes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name')->comment('Tax name');
            $table->float('rate')->comment('Value rate for tax');
            $table->boolean('is_order_option_checked')->default(false)->comment('Value rate for tax');
            $table->enum('type', TaxTypeEnum::toValues())->default(TaxTypeEnum::Added()->value)->comment('1. Added 2. Included');
            $table->enum('option', TaxOptionEnum::toValues())->default(TaxOptionEnum::ToNewItems()->value);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('taxes');
    }
};
