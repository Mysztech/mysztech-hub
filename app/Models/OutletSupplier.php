<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class OutletSupplier extends Pivot
{
    use HasFactory;
    use KeepsDeletedModels;
    protected $table = 'outlet_supplier';

    protected $fillable = [
        'outlet_id',
        'supplier_id',
        'created_at',
        'updated_at'
    ];

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }
}