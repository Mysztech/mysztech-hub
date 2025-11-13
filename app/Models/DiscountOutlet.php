<?php

namespace App\Models;

use App\Observers\DiscountOutletObserver;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\Pivot;
// use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class DiscountOutlet extends Pivot
{
    use HasFactory;
    // use KeepsDeletedModels;

    protected $table = 'discount_outlet';

    protected $fillable = ['discount_id', 'outlet_id', 'created_at', 'updated_at'];

    public function discount()
    {
        return $this->belongsTo(Discount::class);
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }
}
