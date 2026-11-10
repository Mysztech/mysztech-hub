<?php

namespace App\Models;

use App\Enums\ItemSoldByEnum;
use App\Traits\KeepsDeletedPivots;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class Item extends Model
{
    use HasFactory;
    use HasUlids;
    use KeepsDeletedModels;
    use KeepsDeletedPivots;

    protected $fillable = [
        'id',
        'name',
        'category_id',
        'variant_option_json',
        'variants_enabled',
        'barcode',
        'description',
        'sold_by',
        'unit',
        'sku',
        'price',
        'outlet_pricing_enabled',
        'cost',
        'item_representation_id',
        'required_modifier_num',
        'created_at',
        'updated_at',
        'tracking_enabled',
        'inventory_id',
    ];

    protected function casts(): array
    {
        return [
            'variants' => 'array',
            // 'modifiers' => 'array',
            'variant_option_json' => 'array',
            'variants_enabled' => 'boolean',
            'tracking_enabled' => 'boolean',
            'outlet_pricing_enabled' => 'boolean',
            'packaging_enabled' => 'boolean',
        ];
    }

    protected $appends = [
        'formatted_quantity',
        'total_cost',
        'gross_profit',
    ];

    /**
     * Get the formatted quantity based on sold_by type
     *
     * @return mixed
     */
    public function getFormattedQuantityAttribute()
    {
        // Get the sum of quantities for non-refunded items
        $state = $this->receiptItems()
            ->where('is_refunded', false)
            ->sum('quantity');

        // If no quantity, return 0
        if ($state == 0) {
            return 0;
        }

        // Import the enum
        $itemEnum = ItemSoldByEnum::class;

        // Format based on sold_by type using the enum
        if ($this->sold_by == $itemEnum::Item()->value) {
            return (int) $state;
        } elseif ($this->sold_by == $itemEnum::Measurement()->value) {
            return number_format((float) $state, 3);
        }

        // Default to float if sold_by is not set or is something else
        return number_format((float) $state, 3);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function itemRepresentation(): BelongsTo
    {
        return $this->belongsTo(ItemRepresentation::class, 'item_representation_id');
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function modifiers(): BelongsToMany
    {
        return $this->belongsToMany(Modifier::class, 'item_modifier')->using(ItemModifier::class)->withPivot(['required_num'])->withTimestamps();
    }

    public function packagingUnits(): BelongsToMany
    {
        return $this->belongsToMany(Item::class, 'item_packaging_unit', 'item_id', 'unit_item_id')
            ->using(ItemPackagingUnit::class)
            ->withPivot(['quantity'])
            ->withTimestamps();
    }

    public function usedInPackaging(): BelongsToMany
    {
        return $this->belongsToMany(Item::class, 'item_packaging_unit', 'unit_item_id', 'item_id')
            ->using(ItemPackagingUnit::class)
            ->withPivot(['quantity'])
            ->withTimestamps();
    }

    public function taxes(): BelongsToMany
    {
        return $this->belongsToMany(Tax::class)->using(ItemTax::class)->withTimestamps(); // ->withPivot(['id'])
    }

    public function pageItem(): MorphOne
    {
        return $this->morphOne(PageItem::class, 'page_itemable');
    }

    public function outlets(): BelongsToMany
    {
        return $this->belongsToMany(Outlet::class)->using(ItemOutlet::class)->withTimestamps(); // ->withPivot(['id'])
    }

    /**
     * Explicit selling-price overrides keyed by outlet and (when applicable)
     * the item's stable variant option id. When outlet pricing is disabled,
     * the global price remains the active price; when enabled, rows are required.
     */
    public function outletPrices(): HasMany
    {
        return $this->hasMany(ItemOutletPrice::class);
    }

    public function discounts(): BelongsToMany
    {
        return $this->belongsToMany(Discount::class)->using(DiscountItem::class)->withTimestamps(); // ->withPivot(['id'])
    }

    public function receipts(): HasManyThrough
    {
        return $this->hasManyThrough(
            Receipt::class,     // Final model
            ReceiptItem::class, // Intermediate model
            'item_id',      // FK on ReceiptItem table
            'id',               // FK on Receipt table (usually ReceiptItem has receipt_id)
            'id',               // Local key on Category table
            'receipt_id'        // Local key on ReceiptItem table
        )->distinct();
    }

    public function receiptItems()
    {
        return $this->hasMany(ReceiptItem::class);
    }

    /**
     * Get the total cost of non-refunded items
     *
     * @return float
     */
    public function getTotalCostAttribute()
    {
        $totalCost = 0;
        $receiptItems = $this->receiptItems()
            ->where('is_refunded', false)
            ->get();

        foreach ($receiptItems as $item) {
            $totalCost += $item->cost * $item->quantity;
        }

        return $totalCost;
    }

    /**
     * Get the gross profit (net sales - total cost)
     *
     * @return float
     */
    public function getGrossProfitAttribute()
    {
        $netSales = $this->receiptItems()
            ->where('is_refunded', false)
            ->sum('net_sale');

        return $netSales - $this->total_cost;
    }

    public function getGrossSalesAttribute()
    {
        $grossSales = $this->receiptItems()
            ->where('is_refunded', false)
            ->sum('net_sale');

        return $grossSales - $this->total_cost;
    }

    public function scopeFilterByReceiptItems(Builder $query, array $filter): Builder
    {
        $outletIds = $filter['outlet_ids'] ?? [];
        $status = $filter['status'] ?? null;

        return $query
            ->whereHas('receiptItems', function ($q) use ($outletIds, $status) {
                $q->when($outletIds, fn ($q) => $q->whereIn('outlet_id', $outletIds))
                    ->when($status, fn ($q) => $q->where('status', $status));
            })
            ->with(['receiptItems' => function ($q) use ($outletIds, $status) {
                $q->when($outletIds, fn ($q) => $q->whereIn('outlet_id', $outletIds))
                    ->when($status, fn ($q) => $q->where('status', $status));
            }]);
    }

    public function inventory(): BelongsTo
    {
        return $this->belongsTo(Inventory::class);
    }

    public function enableTracking(?array $originalVariantOptionJson = [])
    {
        $this->refresh();
        $staff = Auth::user()->staff;
        $outletIds = $this->outlets()->pluck('outlets.id')->toArray();

        // Check if item has variants using the variants_enabled boolean
        $hasVariants = $this->variants_enabled;

        // Check for any variants with null inventory_id that need to be created
        $variantsNeedingInventory = [];
        if ($hasVariants) {
            foreach ($this->variant_option_json as $variant) {
                if (empty($variant['inventory_id'] ?? null)) {
                    $variantsNeedingInventory[] = $variant;
                }
            }
            $inventoryIds = array_filter(array_column($this->variant_option_json, 'inventory_id'), fn ($id) => ! empty($id));
        } else {
            // For non-variant items, also check if inventory exists by name (in case reference was lost)
            $existingInventory = $this->inventory_id
                ? Inventory::find($this->inventory_id)
                : Inventory::where('name', $this->name)
                    ->where('company_id', $staff?->company_id)
                    ->first();

            if ($existingInventory) {
                // Restore the reference if it was lost
                if ($this->inventory_id !== $existingInventory->id) {
                    $this->inventory_id = $existingInventory->id;
                    $this->save();
                }
                $inventoryIds = [$existingInventory->id];
            } else {
                $inventoryIds = [];
            }
        }

        // If all variants need inventory OR no inventory exists at all, do first-time setup
        if (empty($inventoryIds) && empty($variantsNeedingInventory)) {
            // No variants, simple item with no inventory - create new inventory
            if (! $hasVariants) {
                $inventory = Inventory::createFromItem($this, $outletIds, null, $staff);
                $this->inventory_id = $inventory->id;
                $this->save();
                $this->refresh();
            }
        } elseif (empty($inventoryIds) && ! empty($variantsNeedingInventory)) {
            // All variants need inventory - first time tracking enabled
            DB::transaction(function () use ($hasVariants, $staff, $outletIds) {
                if ($hasVariants) {
                    $newVariantOptionJson = [];
                    foreach ($this->variant_option_json as $variant) {
                        $inventory = Inventory::createFromItem($this, $outletIds, $variant, $staff);
                        $variant['inventory_id'] = $inventory->id;
                        $newVariantOptionJson[] = $variant;
                    }
                    $this->variant_option_json = $newVariantOptionJson;
                    $this->save();
                    $this->refresh();
                } else {
                    $inventory = Inventory::createFromItem($this, $outletIds, null, $staff);
                    $this->inventory_id = $inventory->id;
                    $this->save();
                    $this->refresh();
                }
            });
        } elseif (! empty($inventoryIds)) {
            // Some or all variants have inventory - handle existing inventory scenarios
            $variantHasChanged = $this->getChanges()['variant_option_json'] ?? false;
            $itemNameHasChanged = $this->getChanges()['name'] ?? false;

            if ($itemNameHasChanged) {
                $this->syncInventoryNames($hasVariants, $inventoryIds);
            }

            if ($variantHasChanged) {
                $this->handleVariantChanges($variantHasChanged, $originalVariantOptionJson, $staff, $outletIds);
            }

            // Create inventories for variants with null inventory_id
            if (! empty($variantsNeedingInventory)) {
                $this->createMissingVariantInventories($variantsNeedingInventory, $variantHasChanged, $originalVariantOptionJson, $staff, $outletIds);
            }

            // Re-enable existing inventories and sync their data
            $this->syncExistingInventories($hasVariants, $inventoryIds);
        }
    }

    /**
     * Disable every inventory of this item. The inventory_id references are
     * kept so tracking can be re-enabled later.
     */
    public function disableTracking(): void
    {
        $inventoryIds = array_column($this->variant_option_json ?? [], 'inventory_id');
        if ($this->inventory_id) {
            $inventoryIds[] = $this->inventory_id;
        }

        $inventoryIds = array_filter($inventoryIds);

        if (! empty($inventoryIds)) {
            Inventory::whereIn('id', $inventoryIds)->update(['is_enabled' => false]);
        }
    }

    /**
     * Every inventory outlet row of this item's own (non variant) inventory.
     */
    public function inventoryOutlets(): HasMany
    {
        return $this->hasMany(InventoryOutlet::class, 'inventory_id', 'inventory_id');
    }

    /**
     * Every inventory id linked to this item, item level and variant level.
     *
     * @return array<int, string>
     */
    public function allInventoryIds(): array
    {
        $inventoryIds = array_column($this->variant_option_json ?? [], 'inventory_id');

        if ($this->inventory_id) {
            $inventoryIds[] = $this->inventory_id;
        }

        return array_values(array_unique(array_filter($inventoryIds)));
    }

    /**
     * The low stock threshold currently stored on this item's inventory outlets.
     * The value is shared by every outlet, so the first one found is returned.
     */
    public function getLowStockThreshold(): ?float
    {
        $inventoryIds = $this->allInventoryIds();

        if (empty($inventoryIds)) {
            return null;
        }

        $threshold = InventoryOutlet::whereIn('inventory_id', $inventoryIds)
            ->whereNotNull('low_stock_threshold')
            ->value('low_stock_threshold');

        return $threshold === null ? null : (float) $threshold;
    }

    /**
     * Apply a single low stock threshold to every inventory outlet of this item.
     * The column stays on the inventory_outlet pivot, the form just edits them all at once.
     */
    public function applyLowStockThreshold(mixed $threshold): void
    {
        $inventoryIds = $this->allInventoryIds();

        if (empty($inventoryIds)) {
            return;
        }

        // Saved one model at a time on purpose: a builder update() would skip
        // InventoryOutletObserver (and the tracked-model sync behind it), so the
        // new threshold would never reach the POS devices.
        InventoryOutlet::whereIn('inventory_id', $inventoryIds)
            ->get()
            ->each(function (InventoryOutlet $inventoryOutlet) use ($threshold) {
                $inventoryOutlet->low_stock_threshold = $threshold ?? 0;
                $inventoryOutlet->save();
            });
    }

    /**
     * Sync inventory names when item name changes.
     */
    protected function syncInventoryNames(bool $hasVariants, array $inventoryIds): void
    {
        if ($hasVariants) {
            foreach ($this->variant_option_json as $variant) {
                if (! empty($variant['inventory_id'])) {
                    $name = $this->name.' '.$variant['name'];
                    Inventory::where('id', $variant['inventory_id'])->update(['name' => $name]);
                    InventoryTransaction::where('inventory_id', $variant['inventory_id'])->update(['name' => $name]);
                }
            }
        } else {
            Inventory::whereIn('id', $inventoryIds)->update(['name' => $this->name]);
            InventoryTransaction::whereIn('inventory_id', $inventoryIds)->update(['name' => $this->name]);
        }
    }

    /**
     * Handle variant changes (add/remove/update).
     */
    protected function handleVariantChanges(string|array $variantHasChanged, array $originalVariantOptionJson, Staff $staff, array $outletIds): void
    {
        $new = is_array($variantHasChanged)
            ? $variantHasChanged
            : (json_decode($variantHasChanged, true) ?? []);
        $old = $originalVariantOptionJson;

        $oldMap = collect($old)->keyBy('id');
        $newMap = collect($new)->keyBy('id');

        // Detect changes
        $removed = $oldMap->keys()->diff($newMap->keys());
        $added = $newMap->keys()->diff($oldMap->keys());
        $updated = $newMap->keys()
            ->intersect($oldMap->keys())
            ->filter(fn ($id) => $newMap[$id] != $oldMap[$id]);

        // Remove deleted variants
        if ($removed->isNotEmpty()) {
            $ids = $oldMap->only($removed)->pluck('inventory_id')->filter()->toArray();
            Inventory::whereIn('id', $ids)->delete();
        }

        // Add new variants
        foreach ($added as $id) {
            $variant = $newMap[$id];
            $inventory = Inventory::createFromItem($this, $outletIds, $this->normalizeVariantPayload($variant), $staff);

            $new = array_map(function ($item) use ($id, $inventory) {
                if ($item['id'] == $id) {
                    $item['inventory_id'] = $inventory->id;
                }

                return $item;
            }, $new);
        }

        $this->variant_option_json = $new;
        $this->save();
        $this->refresh();

        // Update existing variants
        foreach ($updated as $id) {
            $variant = $newMap[$id];
            $inventory = Inventory::find($variant['inventory_id']);
            if ($inventory) {
                $inventory->updateFromItem($this, $this->normalizeVariantPayload($variant));
                $inventory->transactions()->update(['name' => $inventory->name]);
            }
        }
    }

    /**
     * Normalize variant payloads to arrays for inventory operations.
     */
    protected function normalizeVariantPayload(mixed $variant): array
    {
        if (is_array($variant)) {
            return $variant;
        }

        if ($variant instanceof Arrayable) {
            return $variant->toArray();
        }

        if ($variant instanceof \stdClass) {
            return (array) $variant;
        }

        return [];
    }

    /**
     * Create inventories for variants with null inventory_id.
     */
    protected function createMissingVariantInventories(array $variantsNeedingInventory, $variantHasChanged, array $originalVariantOptionJson, Staff $staff, array $outletIds): void
    {
        $alreadyCreatedIds = [];

        if ($variantHasChanged) {
            $new = json_decode($variantHasChanged, true);
            $oldMap = collect($originalVariantOptionJson)->keyBy('id');
            $newMap = collect($new)->keyBy('id');
            $alreadyCreatedIds = $newMap->keys()->diff($oldMap->keys())->toArray();
        }

        DB::transaction(function () use ($variantsNeedingInventory, $staff, $outletIds, $alreadyCreatedIds) {
            $updatedJson = $this->variant_option_json;

            foreach ($variantsNeedingInventory as $variant) {
                if (in_array($variant['id'], $alreadyCreatedIds)) {
                    continue;
                }

                $inventory = Inventory::createFromItem($this, $outletIds, $variant, $staff);

                $updatedJson = array_map(function ($item) use ($variant, $inventory) {
                    if ($item['id'] == $variant['id']) {
                        $item['inventory_id'] = $inventory->id;
                    }

                    return $item;
                }, $updatedJson);
            }

            $this->variant_option_json = $updatedJson;
            $this->save();
            $this->refresh();
        });
    }

    /**
     * Sync existing inventories with item/variant data, including outlets.
     */
    protected function syncExistingInventories(bool $hasVariants, array $inventoryIds): void
    {
        $outletIds = $this->outlets()->pluck('outlets.id')->toArray();

        if ($hasVariants) {
            foreach ($this->variant_option_json as $variant) {
                if (! empty($variant['inventory_id'])) {
                    $inventory = Inventory::find($variant['inventory_id']);
                    if ($inventory) {
                        $inventory->updateFromItem($this, $variant);
                        $inventory->outlets()->sync($outletIds);
                    }
                }
            }
        } else {
            foreach ($inventoryIds as $inventoryId) {
                $inventory = Inventory::find($inventoryId);
                if ($inventory) {
                    $inventory->updateFromItem($this);
                    $inventory->outlets()->sync($outletIds);
                }
            }
        }
    }
}
