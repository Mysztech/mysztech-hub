<?php

namespace Database\Seeders;

use App\Models\Feature;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Feature init
        // Feature::create([
        //     'id' => 1,
        //     'name' => 'Time Clock',
        //     'description' => "Track staff's clock in/out time and calculate their total work hours",
        //     'icon' => 'heroicon-o-clock',
        // ]);
        // Feature::create([
        //     'id' => 2,
        //     'name' => 'Open Orders',
        //     'description' => 'Allow to save and edit orders before completing a payment',
        //     'icon' => 'heroicon-o-folder-plus',
        // ]);
        // Feature::create([
        //     'id' => 3,
        //     'name' => 'Department Printers',
        //     'description' => 'Send orders to department printer or display',
        //     'icon' => 'heroicon-o-printer',
        // ]);
        // Feature::create([
        //     'id' => 4,
        //     'name' => 'Order Options',
        //     'description' => 'Mark orders as dine in, online or delivery',
        //     'icon' => 'heroicon-o-squares-2x2',
        // ]);
        // Feature::create([
        //     'id' => 5,
        //     'name' => 'Layout Management',
        //     'description' => 'Enable/disable layout management on POS device',
        //     'icon' => 'heroicon-o-squares-2x2',
        // ]);

        $this->call(SQLSeeder::class);
    }
}
