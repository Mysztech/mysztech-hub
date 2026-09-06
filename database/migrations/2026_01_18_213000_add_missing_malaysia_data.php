<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Adds missing Malaysia divisions and cities
     */
    public function up(): void
    {
        $malaysiaCountryId = 87;

        // Reference data seeded by khsing/world, not by any migration. Under
        // MySQL these inserts ran with FOREIGN_KEY_CHECKS=0 and silently
        // created orphans when the seeder had not run; PostgreSQL enforces the
        // constraint, so skip instead when the prerequisite rows are absent.
        $hasMalaysia = DB::table('world_countries')->where('id', $malaysiaCountryId)->exists();

        if (! $hasMalaysia) {
            return;
        }

        // 1. Add Putrajaya Federal Territory Division
        $putrajayaDivisionId = DB::table('world_divisions')->insertGetId([
            'country_id' => $malaysiaCountryId,
            'name' => 'Putrajaya',
            'full_name' => 'Federal Territory of Putrajaya',
            'code' => 'pj',
            'has_city' => 1,
        ]);

        // 2. Define all cities to add
        $citiesToAdd = [
            // Putrajaya (new division)
            ['division_id' => $putrajayaDivisionId, 'name' => 'Putrajaya', 'full_name' => 'Putrajaya'],

            // Johor (ID: 10) - 2 cities
            ['division_id' => 10, 'name' => 'Kulai', 'full_name' => 'Kulai'],
            ['division_id' => 10, 'name' => 'Tangkak', 'full_name' => 'Tangkak'],

            // Kedah (ID: 11) - 3 cities
            ['division_id' => 11, 'name' => 'Sik', 'full_name' => 'Sik'],
            ['division_id' => 11, 'name' => 'Yan', 'full_name' => 'Yan'],
            ['division_id' => 11, 'name' => 'Pokok Sena', 'full_name' => 'Pokok Sena'],

            // Kelantan (ID: 12) - 1 city
            ['division_id' => 12, 'name' => 'Cherang Ruku', 'full_name' => 'Cherang Ruku'],

            // Perak (ID: 18) - 7 cities
            ['division_id' => 18, 'name' => 'Manjung', 'full_name' => 'Manjung'],
            ['division_id' => 18, 'name' => 'Kerian', 'full_name' => 'Kerian'],
            ['division_id' => 18, 'name' => 'Hilir Perak', 'full_name' => 'Hilir Perak'],
            ['division_id' => 18, 'name' => 'Perak Tengah', 'full_name' => 'Perak Tengah'],
            ['division_id' => 18, 'name' => 'Hulu Perak', 'full_name' => 'Hulu Perak'],
            ['division_id' => 18, 'name' => 'Bagan Datuk', 'full_name' => 'Bagan Datuk'],
            ['division_id' => 18, 'name' => 'Muallim', 'full_name' => 'Muallim'],

            // Pulau Pinang (ID: 20) - 5 cities
            ['division_id' => 20, 'name' => 'Timur Laut', 'full_name' => 'Timur Laut'],
            ['division_id' => 20, 'name' => 'Barat Daya', 'full_name' => 'Barat Daya'],
            ['division_id' => 20, 'name' => 'Seberang Perai Utara', 'full_name' => 'Seberang Perai Utara'],
            ['division_id' => 20, 'name' => 'Seberang Perai Tengah', 'full_name' => 'Seberang Perai Tengah'],
            ['division_id' => 20, 'name' => 'Seberang Perai Selatan', 'full_name' => 'Seberang Perai Selatan'],

            // Sabah (ID: 21) - 4 cities
            ['division_id' => 21, 'name' => 'Kalabakan', 'full_name' => 'Kalabakan'],
            ['division_id' => 21, 'name' => 'Telupid', 'full_name' => 'Telupid'],
            ['division_id' => 21, 'name' => 'Tongod', 'full_name' => 'Tongod'],
            ['division_id' => 21, 'name' => 'Putatan', 'full_name' => 'Putatan'],

            // Sarawak (ID: 22) - 8 cities
            ['division_id' => 22, 'name' => 'Lawas', 'full_name' => 'Lawas'],
            ['division_id' => 22, 'name' => 'Bau', 'full_name' => 'Bau'],
            ['division_id' => 22, 'name' => 'Lundu', 'full_name' => 'Lundu'],
            ['division_id' => 22, 'name' => 'Marudi', 'full_name' => 'Marudi'],
            ['division_id' => 22, 'name' => 'Belaga', 'full_name' => 'Belaga'],
            ['division_id' => 22, 'name' => 'Simunjan', 'full_name' => 'Simunjan'],
            ['division_id' => 22, 'name' => 'Asajaya', 'full_name' => 'Asajaya'],
            ['division_id' => 22, 'name' => 'Dalat', 'full_name' => 'Dalat'],
        ];

        // 3. Insert all cities whose division actually exists — the hardcoded
        //    division ids below likewise come from the seeder.
        $existingDivisions = DB::table('world_divisions')
            ->whereIn('id', array_column($citiesToAdd, 'division_id'))
            ->pluck('id')
            ->all();

        foreach ($citiesToAdd as $city) {
            if (! in_array($city['division_id'], $existingDivisions, true)) {
                continue;
            }

            DB::table('world_cities')->insert([
                'country_id' => $malaysiaCountryId,
                'division_id' => $city['division_id'],
                'name' => $city['name'],
                'full_name' => $city['full_name'],
                'code' => null,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $malaysiaCountryId = 87;

        // Get Putrajaya division ID
        $putrajaya = DB::table('world_divisions')
            ->where('country_id', $malaysiaCountryId)
            ->where('name', 'Putrajaya')
            ->first();

        // Cities to remove (by name)
        $cityNames = [
            'Putrajaya', 'Kulai', 'Tangkak', 'Sik', 'Yan', 'Pokok Sena',
            'Cherang Ruku', 'Manjung', 'Kerian', 'Hilir Perak', 'Perak Tengah',
            'Hulu Perak', 'Bagan Datuk', 'Muallim', 'Timur Laut', 'Barat Daya',
            'Seberang Perai Utara', 'Seberang Perai Tengah', 'Seberang Perai Selatan',
            'Kalabakan', 'Telupid', 'Tongod', 'Putatan', 'Lawas', 'Bau', 'Lundu',
            'Marudi', 'Belaga', 'Simunjan', 'Asajaya', 'Dalat'
        ];

        // Remove cities (only those added by this migration)
        DB::table('world_cities')
            ->where('country_id', $malaysiaCountryId)
            ->whereIn('name', $cityNames)
            ->delete();

        // Remove Putrajaya division
        if ($putrajaya) {
            DB::table('world_divisions')->where('id', $putrajaya->id)->delete();
        }
    }
};
