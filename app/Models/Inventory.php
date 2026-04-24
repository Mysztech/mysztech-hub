<?php

namespace App\Models;

use App\Observers\InventoryObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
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
        return $this->belongsToMany(Outlet::class, 'inventory_outlet')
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

        $this->current_quantity = $this->outlets()->sum('current_quantity');
        $this->updated_by_id = Auth::user()->staff->id;
        $this->save();
    }

    public function getBarcodeAttribute()
    {
        // Find barcode  from item or from item.variant_option_json
        return $this->item->barcode ?? json_decode($this->item->variant_option_json)->barcode;
    }
}
