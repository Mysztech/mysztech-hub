<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class PosDevice extends Model
{
    use HasFactory;
    use HasUlids;
    use KeepsDeletedModels;
    
    protected $fillable = [
        'id',
        'outlet_id',
        'name',
        'code',
        'next_rn_receipt',
        'is_active',
        'is_main_device',
        'created_at',
        'updated_at'
    ];


    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_main_device' => 'boolean',
            'next_rn_receipt' => 'integer'
        ];
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class, 'outlet_id');
    }

    public function getIsActiveLabelAttribute()
    {
        return $this->is_active == 1 ? "Activated" : "Inactive";
    }

    public function shifts()
    {
        return $this->hasMany(Shift::class);
    }

    public function printerSettings()
    {
        return $this->hasMany(PrinterSetting::class);
    }

    public function printingLogs()
    {
        return $this->hasMany(PrintingLog::class);
    }

    public function cashDrawerLogs()
    {
        return $this->hasMany(CashDrawerLog::class);
    }

    public function errorLogs()
    {
        return $this->hasMany(ErrorLog::class);
    }
}
