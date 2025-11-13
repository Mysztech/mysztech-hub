<?php

namespace App\Models;

use App\Observers\DiscountItemObserver;
use App\Traits\HasOutletsThroughRelation;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class DiscountItem extends Pivot
{
    use HasFactory;
    use HasOutletsThroughRelation;
    use KeepsDeletedModels;

    protected $table = 'discount_item';

    protected $fillable = ['discount_id', 'item_id', 'created_at', 'updated_at'];

    public function discount()
    {
        return $this->belongsTo(Discount::class);
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}
