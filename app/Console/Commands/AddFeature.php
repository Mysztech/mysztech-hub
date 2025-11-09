<?php

namespace App\Console\Commands;

use Throwable;
use App\Models\Company;
use App\Models\Feature;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\PromptsForMissingInput;

class AddFeature extends Command implements PromptsForMissingInput
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:add-feature {feature : The name of the feature} {description : The description of the feature} {icon : Heroicon for the feature}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Add a feature to every company';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $feature = $this->argument('feature');
        $desc = $this->argument("description");
        $icon = $this->argument("icon");

        $this->info("Adding feature : {$feature} | {$desc}!");

        try {
            $added = Feature::create([
                'name' => $feature,
                'description' => $desc,
                'icon' => $icon
            ]);

            $added->companies()->syncWithoutDetaching(Company::get()->pluck('id')->toArray());

            $this->info("Feature added!");
        } catch (Throwable $th) {
            $this->fail('Something went wrong.');
        }
    }

    protected function promptForMissingArgumentsUsing(): array
    {
        return [
            'feature' => 'What is the name of the new feature?',
            'description' => 'Write feature\'s description',
            'icon' => 'Which heroicon is for this feature?'
        ];
    }
}
