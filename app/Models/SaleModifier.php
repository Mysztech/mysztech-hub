<?php

namespace App\Models;

use App\Traits\HasOutletsThroughRelation;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SaleModifier extends Model
{
    use HasFactory;
    use HasUlids;
    use HasOutletsThroughRelation;

    protected $fillable = [
        'id',
        'sale_item_id',
        'modifier_id',
        'created_at',
        'updated_at'
    ];

    protected $casts = [];
    // Relations
    public function saleItem()
    {
        return $this->belongsTo(SaleItem::class);
    }
    public function modifier()
    {
        return $this->belongsTo(Modifier::class);
    }
}
