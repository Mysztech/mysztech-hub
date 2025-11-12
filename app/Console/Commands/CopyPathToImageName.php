<?php

namespace App\Console\Commands;

use App\Models\ItemRepresentation;
use App\Models\ReceiptSetting;
use App\Models\Slideshow;
use Illuminate\Console\Command;

class CopyPathToImageName extends Command
{
    protected $signature = 'app:copy-path-to-image-name';

    protected $description = 'Copy path/logo values to their corresponding name columns';

    public function handle(): int
    {
        $this->info('Starting to copy path values to name columns...');

        $this->copyItemRepresentationPaths();
        $this->copyReceiptSettingLogos();
        $this->copySlideshowImages();

        $this->info('All data copied successfully!');

        return self::SUCCESS;
    }

    private function copyItemRepresentationPaths(): void
    {
        $this->info('Copying item_representations image_path to image_name...');

        $items = ItemRepresentation::whereNotNull('image_path')
            ->whereNull('image_name')
            ->get();

        $items->each(function ($item) {
            $item->update([
                'image_name' => basename($item->image_path),
            ]);
        });

        $this->line("  Copied {$items->count()} records");
    }

    private function copyReceiptSettingLogos(): void
    {
        $this->info('Copying receipt_settings logos to logo names...');

        $emailSettings = ReceiptSetting::whereNotNull('emailed_logo')
            ->whereNull('emailed_logo_name')
            ->get();

        $emailSettings->each(function ($setting) {
            $setting->update([
                'emailed_logo_name' => basename($setting->emailed_logo),
            ]);
        });

        $this->line("  Copied {$emailSettings->count()} emailed_logo records");

        $printSettings = ReceiptSetting::whereNotNull('printed_logo')
            ->whereNull('printed_logo_name')
            ->get();

        $printSettings->each(function ($setting) {
            $setting->update([
                'printed_logo_name' => basename($setting->printed_logo),
            ]);
        });

        $this->line("  Copied {$printSettings->count()} printed_logo records");
    }

    private function copySlideshowImages(): void
    {
        $this->info('Copying slideshows images to image_names...');

        $slideshows = Slideshow::whereNotNull('images')
            ->whereNull('image_names')
            ->get();

        $slideshows->each(function ($slideshow) {
            if (is_array($slideshow->images) && count($slideshow->images) > 0) {
                $slideshow->update([
                    'image_names' => array_map(fn ($image) => basename($image), $slideshow->images),
                ]);
            }
        });

        $this->line("  Copied {$slideshows->count()} records");
    }
}
