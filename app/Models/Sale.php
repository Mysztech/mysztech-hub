<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\PredefinedOrder;
use App\Models\OrderOption;
use App\Models\Outlet;
use App\Models\Staff;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;


class Sale extends Model
{
    use HasFactory;
    use HasUlids;
    use KeepsDeletedModels;
    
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
        'sale_item_count',
        'charged_at',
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

    public function updateSaleItemCount(): void
    {
        $this->sale_item_count = $this->saleItems()->count();
        $this->saveQuietly();
    }

    protected function saleItemCount(): Attribute
    {
        return Attribute::make(
            get: fn($value) => $value ?? $this->saleItems()->count(),
            set: fn($value) => $value,
        );
    }
}
