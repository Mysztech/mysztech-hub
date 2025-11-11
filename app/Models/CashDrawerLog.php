<?php

namespace App\Models;

use Database\Factories\CashDrawerLogFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class CashDrawerLog extends Model
{
    /** @use HasFactory<CashDrawerLogFactory> */
    use HasFactory, HasUlids;
    use KeepsDeletedModels;

    protected $fillable = [
        'id',
        'pos_device_name',
        'pos_device_id',
        'activity',
        'staff_name',
        'shift_id',
        'shift_start_at',
        'company_id',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'shift_start_at' => 'datetime:d-m-Y h:i A'
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class);
    }

    public function posDevice()
    {
        return $this->belongsTo(PosDevice::class);
    }
}
