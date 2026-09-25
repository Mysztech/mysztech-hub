<?php

namespace App\Models;

use App\Observers\InventoryObserver;
use App\Traits\KeepsDeletedPivots;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Auth;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

// #[ObservedBy(InventoryObserver::class)]
class Inventory extends Model
{
    use HasFactory;
    use HasUlids;
    use KeepsDeletedModels;
    use KeepsDeletedPivots;

    protected $fillable = [
        'name',
        'id',
        'company_id',
        'current_quantity',
        'average_cost',
        'selling_price',
        'last_cost',
        'created_by_id',
        'updated_by_id',
        'created_at',
        'updated_at',
        'category_id',
        'is_enabled',
        'barcode',
        'sku',
    ];

    protected $casts = [
        'current_quantity' => 'decimal:3',
        'average_cost' => 'decimal:4',
        'selling_price' => 'decimal:4',
        'last_cost' => 'decimal:4',
        'is_enabled' => 'boolean',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function outlets(): BelongsToMany
    {
        // using(): without a pivot model, updateExistingPivot()/sync()/attach() write with raw
        // queries and fire no model events, so InventoryOutlet changes were never synced to devices.
        return $this->belongsToMany(Outlet::class, 'inventory_outlet')
            ->using(InventoryOutlet::class)
            ->withPivot(['current_quantity', 'low_stock_threshold', 'low_stock_notified_at', 'is_enabled'])
            ->withTimestamps();
    }

    public function item(): HasOne
    {
        return $this->hasOne(Item::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function defaultSupplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'default_supplier_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'created_by_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'updated_by_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(InventoryTransaction::class);
    }

    public function adjustStock($data)
    {
        // Create a new inventory transaction
        $this->transactions()->create([
            'company_id' => $data['company_id'],
            'outlet_id' => $data['outlet_id'] ?? null,
            'type' => $data['type'],
            'reason' => $data['reason'],
            'quantity' => $data['quantity'],
            'counted_quantity' => $data['counted_quantity'],
            'difference_quantity' => $data['difference_quantity'],
            'unit_cost' => $data['unit_cost'],
            'total_cost' => $data['total_cost'],
            'supplier_id' => $data['supplier_id'] ?? null,
            'performed_by_id' => Auth::user()->staff->id,
            'performed_at' => now(),
            'notes' => $data['notes'] ?? null,
            'stock_after' => $data['stock_after'],
        ]);

        // Note: inventory_outlet.current_quantity is automatically updated by InventoryTransactionObserver

        $this->current_quantity = $this->outlets()->sum('inventory_outlet.current_quantity');
        $this->updated_by_id = Auth::user()->staff->id;
        $this->save();
    }

    /**
     * Build inventory data array from an Item (non-variant) or variant array.
     * Single source of truth for inventory data structure.
     */
    public static function buildDataFromItem(Item $item, ?array $variant = null, ?Staff $staff = null): array
    {
        $staff = $staff ?? Auth::user()?->staff;

        if ($variant) {
            // Variant item
            return [
                'name' => $item->name.' '.($variant['name'] ?? ''),
                'company_id' => $staff?->company_id,
                'average_cost' => $variant['cost'] ?? 0,
                'last_cost' => $variant['cost'] ?? 0,
                'created_by_id' => $staff?->id,
                'updated_by_id' => $staff?->id,
                'selling_price' => $variant['price'] ?? 0,
                'category_id' => $item->category_id,
                'barcode' => $variant['barcode'] ?? null,
                'sku' => $variant['sku'] ?? null,
            ];
        }

        // Non-variant item
        return [
            'name' => $item->name,
            'company_id' => $staff?->company_id,
            'average_cost' => $item->cost ?? 0,
            'last_cost' => $item->cost ?? 0,
            'created_by_id' => $staff?->id,
            'updated_by_id' => $staff?->id,
            'selling_price' => $item->price ?? 0,
            'category_id' => $item->category_id,
            'barcode' => $item->barcode ?? null,
            'sku' => $item->sku ?? null,
        ];
    }

    /**
     * Create or find inventory from an Item (non-variant) or variant, and sync to outlets.
     * Uses firstOrCreate to prevent duplicate inventories with same name+company_id.
     */
    public static function createFromItem(Item $item, array $outletIds, ?array $variant = null, ?Staff $staff = null): self
    {
        $data = self::buildDataFromItem($item, $variant, $staff);

        // Use firstOrCreate to prevent duplicates based on name + company_id
        $inventory = self::firstOrCreate(
            [
                'name' => $data['name'],
                'company_id' => $data['company_id'],
            ],
            $data
        );

        // Re-enable inventory if it was disabled
        if (! $inventory->is_enabled) {
            $inventory->update(['is_enabled' => true]);
        }

        // Sync outlets (use sync to handle both new and existing inventories)
        $inventory->outlets()->syncWithoutDetaching($outletIds);

        return $inventory;
    }

    /**
     * Update inventory from an Item (non-variant) or variant.
     * Only updates relevant fields (cost, price, barcode, sku, category).
     */
    public function updateFromItem(Item $item, ?array $variant = null): bool
    {
        if ($variant) {
            return $this->update([
                'name' => $item->name.' '.($variant['name'] ?? ''),
                'last_cost' => $variant['cost'] ?? 0,
                'average_cost' => $variant['cost'] ?? 0,
                'selling_price' => $variant['price'] ?? 0,
                'category_id' => $item->category_id,
                'barcode' => $variant['barcode'] ?? null,
                'sku' => $variant['sku'] ?? null,
                'is_enabled' => true,
            ]);
        }

        return $this->update([
            'name' => $item->name,
            'last_cost' => $item->cost ?? 0,
            'average_cost' => $item->cost ?? 0,
            'selling_price' => $item->price ?? 0,
            'category_id' => $item->category_id,
            'barcode' => $item->barcode ?? null,
            'sku' => $item->sku ?? null,
            'is_enabled' => true,
        ]);
    }
}
