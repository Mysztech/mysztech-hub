<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class OutletVariant extends Pivot
{
    use HasFactory;
    use KeepsDeletedModels;

    protected $table = 'outlet_variant';

    protected $fillable = [
        'variant_id',
        'outlet_id',
        'created_at',
        'updated_at'
    ];

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }
}
