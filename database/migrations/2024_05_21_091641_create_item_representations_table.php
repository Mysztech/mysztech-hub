<?php

use App\Enums\ItemShapeEnum;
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
        Schema::create('item_representations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('color')->nullable();
            $table->boolean('use_image')->default(false);
            $table->enum('shape', ItemShapeEnum::toValues())->nullable();
            $table->string('image_path')->nullable()->comment('If image_path not null, color or shape must be null');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('item_representations');
    }
};
