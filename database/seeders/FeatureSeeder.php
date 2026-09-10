<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Feature;
use Illuminate\Database\Seeder;

class FeatureSeeder extends Seeder
{
    /**
     * Seed the baseline POS features and make them available to every company.
     */
    public function run(): void
    {
        $features = [
            [
                'name' => 'Time Clock',
                'description' => "Track staff's clock in/out time and calculate their total work hours",
                'icon' => 'heroicon-o-clock',
            ],
            [
                'name' => 'Open Orders',
                'description' => 'Allow to save and edit orders before completing a payment',
                'icon' => 'heroicon-o-folder-plus',
            ],
            [
                'name' => 'Department Printers',
                'description' => 'Send orders to department printer or display',
                'icon' => 'heroicon-o-printer',
            ],
            [
                'name' => 'Order Options',
                'description' => 'Mark orders as dine in, online or delivery',
                'icon' => 'heroicon-o-squares-2x2',
            ],
            [
                'name' => 'Layout Management',
                'description' => 'Enable/disable layout management on POS device',
                'icon' => 'heroicon-o-squares-2x2',
            ],
        ];

        foreach ($features as $feature) {
            Feature::updateOrCreate(['name' => $feature['name']], $feature);
        }

        $featureIds = Feature::pluck('id')->all();

        Company::query()->each(function (Company $company) use ($featureIds): void {
            $company->features()->syncWithoutDetaching($featureIds);
        });
    }
}
