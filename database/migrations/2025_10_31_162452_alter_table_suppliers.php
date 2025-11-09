<?php

use App\Enums\SupplierPaymentType;
use App\Models\Supplier;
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
        Schema::table('suppliers', function (Blueprint $table) {
            $table->string('business_registration_no')->nullable();
            $table->longText('full_address')->nullable();
            $table->enum('type', SupplierPaymentType::toValues())->default(SupplierPaymentType::NA()->value);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropColumn(['business_registration_no', 'full_address', 'type']);
        });
    }
};
