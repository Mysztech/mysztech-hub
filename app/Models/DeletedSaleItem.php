<?php

namespace App\Models;

use Database\Factories\DeletedSaleItemFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class DeletedSaleItem extends Model
{
    /** @use HasFactory<DeletedSaleItemFactory> */
    use HasFactory, HasUlids;
    use KeepsDeletedModels;

    protected $fillable = [
        'id',
        'created_at',
        'updated_at',
        'staff_name',
        'order_number',
        'item_quantity',
        'item_price',
        'item_total_price',
        'item_name',
        'item_sku',
        'item_modifiers',
        'item_variant',
        'pos_device_name',
        'pos_device_code',
        'outlet_name',
        'company_id',
        'outlet_id',
    ];

    protected $casts = [
        'item_modifiers' => 'array',
        'item_variant' => 'array',
    ];


    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }
}
