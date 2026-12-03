<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->setTypes(['1', '2', '3']);
    }

    public function down(): void
    {
        if (DB::table('cash_managements')->where('type', '3')->exists()) {
            throw new RuntimeException('Cannot remove the safe drop type while safe drop records exist.');
        }

        $this->setTypes(['1', '2']);
    }

    private function setTypes(array $types): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE cash_managements DROP CONSTRAINT IF EXISTS cash_managements_type_check');
            $values = implode(', ', array_map(fn ($type) => "'{$type}'", $types));
            DB::statement("ALTER TABLE cash_managements ADD CONSTRAINT cash_managements_type_check CHECK (type IN ({$values}))");
            return;
        }

        Schema::table('cash_managements', function (Blueprint $table) use ($types) {
            $table->enum('type', $types)->nullable()->change();
        });
    }
};
