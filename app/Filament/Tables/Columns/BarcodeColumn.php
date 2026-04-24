<?php

namespace App\Filament\Tables\Columns;

use App\Models\Inventory;
use App\Models\Item;
use Closure;
use Filament\Tables\Columns\Column;
use Illuminate\Database\Eloquent\Builder;

class BarcodeColumn extends Column
{
    protected string $view = 'filament.tables.columns.barcode-column';

    /**
     * Get the barcode associated with an inventory record.
     * Uses evaluate() to properly inject the record.
     * 
     * Data structure:
     * - Non-variant items: Item.inventory_id points to Inventory, barcode is in Item.barcode
     * - Variant items: Item.variant_option_json[]['inventory_id'] points to Inventory, 
     *                  barcode is in the matching variant entry
     */
    public function getBarcodes(): array
    {
        return $this->evaluate(function (Inventory $record): array {
            $barcodes = [];

            // Case 1: Non-variant item - direct relationship via Item.inventory_id
            if ($record->item) {
                if (!empty($record->item->barcode)) {
                    $barcodes[] = $record->item->barcode;
                }
                return $barcodes;
            }

            // Case 2: Variant item - find Item where variant_option_json contains this inventory_id
            $item = Item::where('variant_option_json', 'like', '%"inventory_id":"' . $record->id . '"%')
                ->orWhere('variant_option_json', 'like', '%"inventory_id": "' . $record->id . '"%')
                ->first();

            if ($item) {
                $variantOptions = is_array($item->variant_option_json)
                    ? $item->variant_option_json
                    : json_decode($item->variant_option_json ?? '[]', true);

                foreach ($variantOptions as $variant) {
                    // Find the variant matching this inventory_id
                    if (isset($variant['inventory_id']) && strcasecmp($variant['inventory_id'], $record->id) === 0) {
                        if (!empty($variant['barcode'])) {
                            $barcodes[] = $variant['barcode'];
                        }
                        break;
                    }
                }
            }

            return $barcodes;
        });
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
     * 
     * Handles both:
     * - Non-variant items: Item.inventory_id = Inventory.id, barcode in Item.barcode
     * - Variant items: Item.variant_option_json[].inventory_id = Inventory.id, barcode in variant entry
     */
    public static function searchQuery(Builder $query, string $search): Builder
    {
        $keyword = trim($search);
        $searchPattern = "%{$keyword}%";

        return $query->where(function (Builder $query) use ($searchPattern) {
            // Case 1: Non-variant items - direct relationship via Item.inventory_id
            $query->whereHas(
                'item',
                fn(Builder $q) => $q->where('barcode', 'like', $searchPattern)
            )
                // Case 2: Variant items - search in variant_option_json
                // Find items where variant_option_json contains both this inventory_id AND the barcode
                ->orWhereExists(function ($subquery) use ($searchPattern) {
                    $subquery->selectRaw('1')
                        ->from('items')
                        ->whereRaw("items.variant_option_json LIKE CONCAT('%\"inventory_id\":\"', inventories.id, '\"%')")
                        ->where('items.variant_option_json', 'like', $searchPattern);
                });
        });
    }
}
