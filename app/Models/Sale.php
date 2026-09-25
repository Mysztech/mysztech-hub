<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class Sale extends Model
{
    use HasFactory;
    use HasUlids;
    use KeepsDeletedModels;

    /**
     * sale_items.sale_id has no database foreign key any more (dropped so that
     * items synced from an offline device before their sale can be created),
     * so nothing cascades from a sale to its items. Delete them here. Mass
     * deletes through the query builder skip model events and delete the items
     * themselves (OutletObserver, OutletSalesResetService).
     */
    protected static function booted(): void
    {
        static::deleting(function (Sale $sale): void {
            SaleItem::withoutGlobalScopes()->where('sale_id', $sale->getKey())->delete();
        });
    }

    /**
     * Delete every sale of an outlet together with its items, in one place for
     * the mass-delete paths (see booted() for why the items are deleted by hand).
     *
     * @return array{sale_items: int, sales: int}
     */
    public static function deleteAllForOutlet(string $outletId): array
    {
        $saleIds = static::withoutGlobalScopes()->where('outlet_id', $outletId)->select('id');

        return [
            'sale_items' => SaleItem::withoutGlobalScopes()->whereIn('sale_id', $saleIds)->delete(),
            'sales' => static::withoutGlobalScopes()->where('outlet_id', $outletId)->delete(),
        ];
    }

    protected $fillable = [
        'id',
        'staff_id',
        'customer_id',
        'table_id',
        'table_name',
        'running_number',
        'predefined_order_id',
        'order_option_id',
        'outlet_id',
        'sale_item_ids_to_print',
        'sale_item_ids_to_print_void',
        'name',
        'remarks',
        'total_price',
        'charged_at',
        'sale_items',
        'sale_modifiers',
        'sale_modifier_options',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'running_number' => 'integer',
        'total_price' => 'double',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'charged_at' => 'datetime',
        'sale_item_ids_to_print' => 'array',
        'sale_item_ids_to_print_void' => 'array',
        'sale_items' => 'array',
        'sale_modifiers' => 'array',
        'sale_modifier_options' => 'array',
    ];

    /**
     * Get the predefined order associated with the sale.
     */
    public function predefinedOrder()
    {
        return $this->belongsTo(PredefinedOrder::class, 'predefined_order_id');
    }

    /**
     * Get the order option associated with the sale.
     */
    public function orderOption()
    {
        return $this->belongsTo(OrderOption::class, 'order_option_id');
    }

    /**
     * Get the outlet associated with the sale.
     */
    public function outlet()
    {
        return $this->belongsTo(Outlet::class, 'outlet_id');
    }

    /**
     * Get the staff associated with the sale.
     */
    public function staff()
    {
        return $this->belongsTo(Staff::class, 'staff_id');
    }

    /**
     * Get the customer associated with the sale.
     */
    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function saleItems()
    {
        return $this->hasMany(SaleItem::class);
    }
}
