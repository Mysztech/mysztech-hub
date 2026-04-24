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

            // First, check if this inventory belongs to a variant (search in variant_option_json)
            $variantItem = Item::where('variant_option_json', 'like', '%"inventory_id":"' . $record->id . '"%')
                ->orWhere('variant_option_json', 'like', '%"inventory_id": "' . $record->id . '"%')
                ->first();

            if ($variantItem) {
                // It's a variant - get barcode from variant_option_json
                $variantOptions = is_array($variantItem->variant_option_json)
                    ? $variantItem->variant_option_json
                    : json_decode($variantItem->variant_option_json ?? '[]', true);

                foreach ($variantOptions as $variant) {
                    if (isset($variant['inventory_id']) && strcasecmp($variant['inventory_id'], $record->id) === 0) {
                        if (!empty($variant['barcode'])) {
                            $barcodes[] = $variant['barcode'];
                        }
                        break;
                    }
                }
            } elseif ($record->item) {
                // It's a non-variant item - get barcode from Item.barcode
                if (!empty($record->item->barcode)) {
                    $barcodes[] = $record->item->barcode;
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
     * - Non-variant items: barcode in Item.barcode (via Item.inventory_id relationship)
     * - Variant items: barcode in Item.variant_option_json (no direct relationship)
     */
    public static function searchQuery(Builder $query, string $search): Builder
    {
        $keyword = trim($search);
        $searchPattern = "%{$keyword}%";

        return $query->where(function (Builder $query) use ($searchPattern) {
            // Non-variant: Item.inventory_id = Inventory.id, barcode in Item.barcode
            $query->whereHas('item', fn(Builder $q) => $q->where('barcode', 'like', $searchPattern))
                // Variant: Find items where variant_option_json contains this inventory_id 
                // AND the barcode value exists in the JSON
                // Handle both JSON formats: with space ("inventory_id": ") and without ("inventory_id":")
                ->orWhereRaw("EXISTS (
                    SELECT 1 FROM items 
                    WHERE (
                        items.variant_option_json LIKE CONCAT('%\"inventory_id\": \"', inventories.id, '\"%')
                        OR items.variant_option_json LIKE CONCAT('%\"inventory_id\":\"', inventories.id, '\"%')
                    )
                    AND items.variant_option_json LIKE ?
                )", [$searchPattern]);
        });
    }
}
