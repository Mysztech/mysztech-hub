<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;
use App\Traits\KeepsDeletedPivots;

class PaymentType extends Model
{
    use HasFactory;
    use HasUlids;
    use KeepsDeletedModels;
    use KeepsDeletedPivots;
    
    protected $fillable = [
        'id',
        'name',
        'payment_type_category',
        'auto_rounding',
        'created_at',
        'updated_at',
    ];

    // Cast
    protected $casts = [
        'auto_rounding' => 'boolean',
    ];

    public function outlets(): BelongsToMany
    {
        return $this->belongsToMany(Outlet::class)->using(OutletPaymentType::class)->withTimestamps(); // ->withPivot(['id'])
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(Receipt::class, 'payment_type', 'name');
    }
}
