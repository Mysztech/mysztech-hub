<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class OutletStaff extends Pivot
{
    use HasFactory;
    use KeepsDeletedModels;

    protected $table = 'outlet_staff';

    protected $fillable = ['outlet_id', 'staff_id', 'created_at', 'updated_at'];

    // Outlet relationship
    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }
}
