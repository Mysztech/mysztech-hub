<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class OutletTax extends Pivot
{
    use HasFactory;
    use KeepsDeletedModels;

    protected $table = 'outlet_tax';

    protected $fillable = [
        'tax_id',
        'outlet_id',
        'created_at',
        'updated_at'
    ];


    /**
     * Get the outlet that owns the outlet tax.
     *
     * @return BelongsTo
     */
    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class)->withoutGlobalScopes();
    }

    /**
     * Get the tax that owns the outlet tax.
     *
     * @return BelongsTo
     */
    public function tax(): BelongsTo
    {
        return $this->belongsTo(Tax::class)->withoutGlobalScopes();
    }
}
