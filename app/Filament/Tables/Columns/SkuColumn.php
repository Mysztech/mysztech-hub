<?php

namespace App\Filament\Tables\Columns;

use App\Models\Inventory;
use App\Models\Item;
use Filament\Tables\Columns\Column;
use Illuminate\Database\Eloquent\Builder;

class SkuColumn extends Column
{
    protected string $view = 'filament.tables.columns.sku-column';

    /**
     * Get the SKU associated with an inventory record.
     * Uses evaluate() to properly inject the record.
     * 
     * Data structure:
     * - Non-variant items: Item.inventory_id points to Inventory, sku is in Item.sku
     * - Variant items: Item.variant_option_json[]['inventory_id'] points to Inventory, 
     *                  sku is in the matching variant entry
     */
    public function getSkus(): array
    {
        return $this->evaluate(function (Inventory $record): array {
            $skus = [];

            // First, check if this inventory belongs to a variant (search in variant_option_json)
            $variantItem = Item::where('variant_option_json', 'like', '%"inventory_id":"' . $record->id . '"%')
                ->orWhere('variant_option_json', 'like', '%"inventory_id": "' . $record->id . '"%')
                ->first();

            if ($variantItem) {
                // It's a variant - get sku from variant_option_json
                $variantOptions = is_array($variantItem->variant_option_json)
                    ? $variantItem->variant_option_json
                    : json_decode($variantItem->variant_option_json ?? '[]', true);

                foreach ($variantOptions as $variant) {
                    if (isset($variant['inventory_id']) && strcasecmp($variant['inventory_id'], $record->id) === 0) {
                        if (!empty($variant['sku'])) {
                            $skus[] = $variant['sku'];
                        }
                        break;
                    }
                }
            } elseif ($record->item) {
                // It's a non-variant item - get sku from Item.sku
                if (!empty($record->item->sku)) {
                    $skus[] = $record->item->sku;
                }
            }

            return $skus;
        });
    }

    /**
     * Get the primary SKU for display.
     */
    public function getPrimarySku(): ?string
    {
        $skus = $this->getSkus();
        return $skus[0] ?? null;
    }

    /**
     * Apply search query for SKU searching.
     * 
     * Handles both:
     * - Non-variant items: sku in Item.sku (via Item.inventory_id relationship)
     * - Variant items: sku in Item.variant_option_json with matching inventory_id
     */
    public static function searchQuery(Builder $query, string $search): Builder
    {
        $keyword = trim($search);
        $searchPattern = "%{$keyword}%";

        return $query->where(function (Builder $query) use ($searchPattern, $keyword) {
            // Non-variant: Item.inventory_id = Inventory.id, sku in Item.sku
            $query->whereHas('item', fn(Builder $q) => $q->where('sku', 'like', $searchPattern))
                // Variant: Use JSON_CONTAINS to check SAME object has BOTH inventory_id AND sku
                ->orWhereRaw("EXISTS (
                    SELECT 1 FROM items 
                    WHERE JSON_CONTAINS(
                        items.variant_option_json, 
                        JSON_OBJECT('inventory_id', CAST(inventories.id AS CHAR), 'sku', ?)
                    )
                )", [$keyword]);
        });
    }
}
