<?php

namespace App\Models;

use App\Enums\ItemSoldByEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class Item extends Model
{
    use HasFactory;
    use HasUlids;
    use KeepsDeletedModels;
    protected $fillable = [
        'id',
        'name',
        'category_id',
        'variant_option_json',
        'barcode',
        'description',
        'sold_by',
        'sku',
        'price',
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
            'tracking_enabled' => 'boolean',
        ];
    }

    protected $appends = [
        'formatted_quantity',
        'total_cost',
        'gross_profit'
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
        } else if ($this->sold_by == $itemEnum::Measurement()->value) {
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
        return $this->belongsToMany(Modifier::class, 'item_modifier')->using(ItemModifier::class)->withTimestamps(); //->withPivot(['id'])
    }

    public function taxes(): BelongsToMany
    {
        return $this->belongsToMany(Tax::class)->using(ItemTax::class)->withTimestamps(); //->withPivot(['id'])
    }

    public function pageItem(): MorphOne
    {
        return $this->morphOne(PageItem::class, 'page_itemable');
    }

    public function outlets(): BelongsToMany
    {
        return $this->belongsToMany(Outlet::class)->using(ItemOutlet::class)->withTimestamps(); //->withPivot(['id'])
    }

    public function discounts(): BelongsToMany
    {
        return $this->belongsToMany(Discount::class)->using(ItemDiscount::class)->withTimestamps(); //->withPivot(['id'])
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
                $q->when($outletIds, fn($q) => $q->whereIn('outlet_id', $outletIds))
                    ->when($status, fn($q) => $q->where('status', $status));
            })
            ->with(['receiptItems' => function ($q) use ($outletIds, $status) {
                $q->when($outletIds, fn($q) => $q->whereIn('outlet_id', $outletIds))
                    ->when($status, fn($q) => $q->where('status', $status));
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
        //check if inventory item already exist

        // Check if item has variants
        $hasVariants = !empty($this->variant_option_json);
        // dd($this->variant_option_json, $originalVariantOptionJson);

        // Check for any variants with null inventory_id that need to be created
        $variantsNeedingInventory = [];
        if ($hasVariants) {
            foreach ($this->variant_option_json as $variant) {
                if (empty($variant['inventory_id'] ?? null)) {
                    $variantsNeedingInventory[] = $variant;
                }
            }
            $inventoryIds = array_filter(array_column($this->variant_option_json, 'inventory_id'), fn($id) => !empty($id));
        } else {
            $inventoryIds = $this->inventory_id ? [$this->inventory_id] : [];
        }
        // dd($inventoryIds, $hasVariants, $this->variant_option_json, $originalVariantOptionJson, empty($inventoryIds));

        // If all variants need inventory OR no inventory exists at all, do first-time setup
        if (empty($inventoryIds) && empty($variantsNeedingInventory) && !$hasVariants) {
            // Non-variant item with no inventory - CREATE NEW INVENTORY
            DB::transaction(function () use ($staff, $outletIds) {
                $inventory = Inventory::create([
                    'name' => $this->name,
                    'company_id' => $staff->company_id,
                    'average_cost' => $this->cost ?? 0,
                    'last_cost' => $this->cost ?? 0,
                    'created_by_id' => $staff?->id,
                    'updated_by_id' => $staff?->id,
                    'selling_price' => $this->price ?? 0,
                    'category_id' => $this->category_id,
                    'is_enabled' => true,
                ]);

                $inventory->outlets()->attach($outletIds);

                $this->inventory_id = $inventory->id;
                $this->save();
                $this->refresh();
            });
        } elseif (empty($inventoryIds) && !empty($variantsNeedingInventory)) {
            // All variants need inventory - first time tracking enabled
            DB::transaction(function () use ($hasVariants, $staff, $outletIds) {


                if ($hasVariants) {

                    $newVariantOptionJson = [];
                    // Create inventory for each variant
                    foreach ($this->variant_option_json as $variant) {

                        $inventory = Inventory::create([
                            'name' => $this->name . ' ' . $variant['name'],
                            'company_id' => $staff->company_id,
                            'average_cost' => $variant['cost'] ?? 0,
                            'last_cost' => $variant['cost'] ?? 0,
                            'created_by_id' => $staff?->id,
                            'updated_by_id' => $staff?->id,
                            'selling_price' => $variant['price'] ?? 0,
                            'category_id' => $this->category_id,
                            'is_enabled' => true,
                        ]);

                        $inventory->outlets()->attach($outletIds);

                        // Update variant with inventory ID
                        $variant['inventory_id'] = $inventory->id;
                        $newVariantOptionJson[] = $variant;
                    }
                    // Update item's variant_option_json with inventory IDs
                    $this->variant_option_json = $newVariantOptionJson;
                    $this->save();
                    $this->refresh();
                } else {
                    // Create inventory for item without variants
                    $inventory = Inventory::create([
                        'name' => $this->name,
                        'company_id' => $staff->company_id,
                        'average_cost' => $this->cost ?? 0,
                        'last_cost' => $this->cost ?? 0,
                        'created_by_id' => $staff?->id,
                        'updated_by_id' => $staff?->id,
                        'selling_price' => $this->price ?? 0,
                        'category_id' => $this->category_id,
                        'is_enabled' => true,
                    ]);

                    $inventory->outlets()->attach($outletIds);

                    $this->inventory_id = $inventory->id;
                    $this->save();
                    $this->refresh();
                }
            });
        } else if (!empty($inventoryIds)) {
            // Some or all variants have inventory - handle existing inventory scenarios
            $variantHasChanged =  $this->getChanges()['variant_option_json'] ?? false;
            $itemNameHasChanged =  $this->getChanges()['name'] ?? false;

            if ($itemNameHasChanged) {
                if ($hasVariants) {
                    // Update inventory names for all variants
                    foreach ($this->variant_option_json as $variant) {
                        if (!empty($variant['inventory_id'])) {
                            Inventory::where('id', $variant['inventory_id'])
                                ->update(['name' => $this->name . ' ' . $variant['name']]);
                            InventoryTransaction::where('inventory_id', $variant['inventory_id'])
                                ->update(['name' => $this->name . ' ' . $variant['name']]);
                        }
                    }
                } else {
                    $inventoryIds = $this->inventory_id ? [$this->inventory_id] : [];
                    Inventory::whereIn('id', $inventoryIds)->update(['name' => $this->name]);
                    InventoryTransaction::whereIn('inventory_id', $inventoryIds)->update(['name' => $this->name]);
                }
            }

            if ($variantHasChanged) {
                $new =  json_decode($variantHasChanged, true);
                $old = $originalVariantOptionJson;

                // Convert to keyed arrays for easier comparison (assuming each variant has an 'id' or 'sku' or unique key)
                $oldMap = collect($old)->keyBy('id');
                $newMap = collect($new)->keyBy('id');

                // Detect changes
                $removed = $oldMap->keys()->diff($newMap->keys()); // variants deleted
                $added   = $newMap->keys()->diff($oldMap->keys()); // variants added
                $updated = $newMap->keys()
                    ->intersect($oldMap->keys())
                    ->filter(function ($id) use ($newMap, $oldMap) {
                        return $newMap[$id] != $oldMap[$id]; // variant data changed
                    });

                // ✅ Remove deleted variants
                if ($removed->isNotEmpty()) {
                    $ids = [];
                    $oldMap->only($removed)->each(function ($variant) use (&$ids) {
                        $ids[] = $variant['inventory_id'] ?? 0;
                    });

                    Inventory::whereIn('id', $ids)->delete();
                }

                $outletIds = $this->outlets()->pluck('outlets.id')->toArray();

                // ✅ Add new variants
                foreach ($added as $id) {
                    $variant = $newMap[$id];

                    $inventory = Inventory::create([
                        'name' => $this->name . ' ' . $variant['name'],
                        'company_id' => $staff->company_id,
                        'average_cost' => $variant['cost'] ?? 0,
                        'last_cost' => $variant['cost'] ?? 0,
                        'created_by_id' => $staff?->id,
                        'updated_by_id' => $staff?->id,
                        'selling_price' => $variant['price'] ?? 0,
                        'category_id' => $this->category_id,
                        'is_enabled' => true,
                    ]);

                    $inventory->outlets()->attach($outletIds);

                    // Update variant with inventory ID
                    $new = array_map(function ($item) use ($id, $inventory) {
                        if ($item['id'] == $id) {
                            $item['inventory_id'] = $inventory->id;
                        }
                        return $item;
                    }, $new);
                }
                // Update item's variant_option_json with inventory IDs
                $this->variant_option_json = $new;
                $this->save();
                $this->refresh();

                // ✅ Update existing variants
                foreach ($updated as $id) {
                    $variant = $newMap[$id];
                    $inventory = Inventory::where('id', $variant['inventory_id'])->first();
                    $inventory->update([
                        'name' => $this->name . ' ' . $variant['name']
                    ]);
                    // dd($inventory->transactions->count());
                    $inventory->transactions()->update(['name' => $inventory->name]);
                }
            }
            // ✅ Create inventories for variants with null inventory_id
            // (excluding any that were already handled in the change detection "added" section)
            if (!empty($variantsNeedingInventory)) {
                // Track which variant IDs were already created in the "added" section
                $alreadyCreatedIds = [];

                if ($variantHasChanged) {
                    $new = json_decode($variantHasChanged, true);
                    $oldMap = collect($originalVariantOptionJson)->keyBy('id');
                    $newMap = collect($new)->keyBy('id');
                    $added = $newMap->keys()->diff($oldMap->keys());
                    $alreadyCreatedIds = $added->toArray();
                }

                DB::transaction(function () use ($variantsNeedingInventory, $staff, $outletIds, $alreadyCreatedIds) {
                    $updatedJson = $this->variant_option_json;

                    foreach ($variantsNeedingInventory as $variant) {
                        // Skip if already created in "added" section
                        if (in_array($variant['id'], $alreadyCreatedIds)) {
                            continue;
                        }

                        $inventory = Inventory::create([
                            'name' => $this->name . ' ' . $variant['name'],
                            'company_id' => $staff->company_id,
                            'average_cost' => $variant['cost'] ?? 0,
                            'last_cost' => $variant['cost'] ?? 0,
                            'created_by_id' => $staff?->id,
                            'updated_by_id' => $staff?->id,
                            'selling_price' => $variant['price'] ?? 0,
                            'category_id' => $this->category_id,
                            'is_enabled' => true,
                        ]);

                        $inventory->outlets()->attach($outletIds);

                        // Update variant with inventory ID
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

            // Re-enable existing inventories and update their cost/price
            if ($hasVariants) {
                // Update each variant's inventory with its cost/price
                foreach ($this->variant_option_json as $variant) {
                    if (!empty($variant['inventory_id'])) {
                        Inventory::where('id', $variant['inventory_id'])
                            ->update([
                                'is_enabled' => true,
                                'last_cost' => $variant['cost'] ?? 0,
                                'average_cost' => $variant['cost'] ?? 0,
                                'selling_price' => $variant['price'] ?? 0,
                                'category_id' => $this->category_id,
                            ]);
                    }
                }
            } else {
                // Update single inventory with item's cost/price
                Inventory::whereIn('id', $inventoryIds)
                    ->update([
                        'is_enabled' => true,
                        'last_cost' => $this->cost ?? 0,
                        'average_cost' => $this->cost ?? 0,
                        'selling_price' => $this->price ?? 0,
                        'category_id' => $this->category_id,
                    ]);
            }
        }
    }
}
