<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // PostgreSQL schemas are created from the current enum values (1-4), so there is
        // no legacy data to remap, and running this would corrupt already-correct rows.
        if (DB::getDriverName() === 'pgsql') {
            return;
        }

        // Update valid old → new values
        DB::table('taxes')->where('option', 3)->update(['option' => 1]); // ToAllItems
        DB::table('taxes')->where('option', 4)->update(['option' => 2]); // ToSelectedItems
        DB::table('taxes')->where('option', 5)->update(['option' => 3]); // ToSelectedCategories
        DB::table('taxes')->where('option', 6)->update(['option' => 4]); // DontApply

        // Remove any values that should never exist
        DB::table('taxes')
            ->whereNotIn('option', [1, 2, 3, 4])
            ->update(['option' => 4]);  // fallback to DontApply
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            return;
        }

        // Revert new → old values
        DB::table('taxes')->where('option', 1)->update(['option' => 3]);
        DB::table('taxes')->where('option', 2)->update(['option' => 4]);
        DB::table('taxes')->where('option', 3)->update(['option' => 5]);
        DB::table('taxes')->where('option', 4)->update(['option' => 6]);
    }
};
