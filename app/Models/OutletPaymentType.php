<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\Pivot;
// use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class OutletPaymentType extends Pivot
{
    use HasFactory;
    // use KeepsDeletedModels;

    protected $table = 'outlet_payment_type';

    public $timestamps = false;

    protected $fillable = [
        'payment_type_id',
        'outlet_id',
        'created_at',
        'updated_at'
    ];

    // Outlet Relationships
    public function outlet()
    {   
        return $this->belongsTo(Outlet::class);
    }

    // Payment Type Relationship
    public function paymentType()
    {
        return $this->belongsTo(PaymentType::class);
    }
}
