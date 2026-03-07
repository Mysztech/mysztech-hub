<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class ReceiptSetting extends Model
{
    use HasFactory;
    use HasUlids;
    use KeepsDeletedModels;
    
    protected $fillable = [
        'id',
        'outlet_id',
        'emailed_logo',
        'emailed_logo_name',
        'printed_logo',
        'printed_logo_name',
        'header',
        'footer',
        'created_at',
        'updated_at'
    ];

    protected $casts = [];

    public function outlet()
    {
        return $this->belongsTo(Outlet::class, 'outlet_id');
    }
}
