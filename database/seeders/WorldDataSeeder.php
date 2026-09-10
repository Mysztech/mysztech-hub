<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Loads the complete geographic data set retained from the legacy world
 * package seeders. Those files use named columns, unlike the stale SQL dumps.
 */
class WorldDataSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'WorldContinentsTableSeeder.php',
            'WorldContinentsLocaleTableSeeder.php',
            'WorldCountriesTableSeeder.php',
            'WorldCountriesLocaleTableSeeder.php',
            'WorldDivisionsTableSeeder.php',
            'WorldDivisionsLocaleTableSeeder.php',
            'WorldCitiesTableSeeder.php',
            'WorldCitiesLocaleTableSeeder.php',
            'WorldTablesSeeder.php',
        ] as $file) {
            require_once database_path("seeds/{$file}");
        }

        $this->call(\WorldTablesSeeder::class);
    }
}
