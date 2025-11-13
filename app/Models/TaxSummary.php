<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class TaxSummary extends Model
{
    use KeepsDeletedModels;
    protected $table = 'receipts'; // Use receipts table as base
    public $timestamps = false;
    protected $primaryKey = 'id';

    protected $fillable = [
        'id',
        'name',
        'payment_transactions',
        'payment_amount',
        'refund_transactions',
        'refund_amount',
        'net_amount',
        'total_tax_amount'
    ];

    protected $casts = [
        'payment_transactions' => 'integer',
        'payment_amount' => 'decimal:2',
        'refund_transactions' => 'integer',
        'refund_amount' => 'decimal:2',
        'net_amount' => 'decimal:2',
        'total_tax_amount' => 'decimal:2',
    ];
}
