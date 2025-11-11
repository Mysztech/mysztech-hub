<?php

namespace App\Models;

use App\Observers\ModifierOutletObserver;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class ModifierOutlet extends Pivot
{
    use HasFactory;
    use KeepsDeletedModels;

    protected $table = 'modifier_outlet';

    protected $fillable = ['modifier_id', 'outlet_id', 'created_at', 'updated_at'];

    public function modifier()
    {
        return $this->belongsTo(Modifier::class);
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }
}
