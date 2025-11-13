<?php

namespace App\Models;

use App\Observers\ItemOutletObserver;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\Pivot;
// use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class ItemOutlet extends Pivot
{
    use HasFactory;
    // use KeepsDeletedModels;

    protected $table = 'item_outlet';

    protected $fillable = [
        'item_id',
        'outlet_id',
        'created_at',
        'updated_at'
    ];

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }
}
