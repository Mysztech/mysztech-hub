<?php

namespace App\Filament\Tables\Columns;

use Filament\Tables\Columns\Column;
use Illuminate\Database\Eloquent\Builder;

class BarcodeColumn extends Column
{
    protected string $view = 'filament.tables.columns.barcode-column';

    /**
     * Get all barcodes associated with the inventory item.
     * Returns the item's barcode and any variant barcodes.
     */
    public function getBarcodes(): array
    {
        $record = $this->getRecord();
        $barcodes = [];

        if ($record->item) {
            // Add main item barcode
            if (!empty($record->item->barcode)) {
                $barcodes[] = $record->item->barcode;
            }

            // Add variant barcodes from variant_option_json
            $variantOptions = $record->item->variant_option_json ?? [];

            if (is_string($variantOptions)) {
                $variantOptions = json_decode($variantOptions, true) ?? [];
            }

            foreach ($variantOptions as $variant) {
                if (!empty($variant['barcode'])) {
                    $barcodes[] = $variant['barcode'];
                }
            }
        }

        return array_unique($barcodes);
    }

    /**
     * Get the primary barcode for display.
     */
    public function getPrimaryBarcode(): ?string
    {
        $barcodes = $this->getBarcodes();
        return $barcodes[0] ?? null;
    }

    /**
     * Apply search query for barcode searching.
     */
    public static function searchQuery(Builder $query, string $search): Builder
    {
        $keyword = trim($search);
        $searchPattern = "%{$keyword}%";

        return $query->where(function (Builder $query) use ($searchPattern, $keyword) {
            $query->whereHas(
                'item',
                fn(Builder $q) => $q
                    ->where('barcode', 'like', $searchPattern)
                    ->orWhereJsonContains('variant_option_json', ['barcode' => $keyword])
            );
        });
    }
}
