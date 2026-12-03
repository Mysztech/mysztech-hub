<?php

namespace App\Models;

use App\Enums\CashManagementTypeEnum;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class Shift extends Model
{
    use HasFactory;
    use HasUlids;
    use KeepsDeletedModels;

    protected $fillable = [
        'id',
        'opened_by',
        'closed_by',
        'pos_device_id',
        'pos_device_name',
        'outlet_id',
        'starting_cash',
        'expected_cash',
        'actual_cash',
        'short_cash',
        'is_print',
        'closed_at',
        'cash_payments',
        'cash_refunds',
        'sales_summary_json',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'sales_summary_json' => 'array',
    ];

    protected function startingCash(): Attribute
    {
        return Attribute::make(
            set: fn ($value) => $value ?? 0,
        );
    }

    public function cashManagements(): HasMany
    {
        return $this->hasMany(CashManagement::class);
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }

    public function openedBy()
    {
        return $this->belongsTo(Staff::class, 'opened_by');
    }

    public function closedBy()
    {
        return $this->belongsTo(Staff::class, 'closed_by');
    }

    public function posDevice()
    {
        return $this->belongsTo(PosDevice::class);
    }

    public function receipts()
    {
        return $this->hasMany(Receipt::class);
    }

    public function timecards()
    {
        return $this->hasMany(Timecard::class);
    }

    public function sales()
    {
        return $this->hasMany(Sale::class);
    }

    public function getFormattedCreatedAtAttribute(): string
    {
        return $this->created_at != null ? Carbon::parse($this->created_at)->format('d-m-Y h:i A') : null;
    }

    public function scopeActiveShift($query)
    {
        return $query
            // ->whereHas(
            //     'timecards',
            //     function ($q) {
            //         $q->latest()->whereNull('clock_out');
            //     }
            // )
            ->whereNull('closed_at');
        // ->whereHas('posDevice', function ($q) {
        //     $q->where('is_active', true);
        // })
    }

    public function getFormattedClosedAtAttribute(): string
    {
        return Carbon::parse($this->closed_at)->format('d-m-Y h:i A');
    }

    public function getTotalPaidInAttribute()
    {
        // Cast to string: cash_managements.type is varchar on Postgres.
        return number_format($this->cashManagements()->whereNull('cancelled_at')->where('type', (string) CashManagementTypeEnum::PayIn()->value)->sum('amount'), 2);
    }

    public function getTotalPaidOutAttribute()
    {
        return number_format($this->cashManagements()->whereNull('cancelled_at')->where('type', (string) CashManagementTypeEnum::PayOut()->value)->sum('amount'), 2);
    }

    public function getTotalSafeDropAttribute()
    {
        return number_format($this->cashManagements()->whereNull('cancelled_at')->where('type', (string) CashManagementTypeEnum::SafeDrop()->value)->sum('amount'), 2);
    }

    public function getTotalCashRoundingAttribute()
    {
        return $this->receipts()->sum('total_cash_rounding');
    }

    public function printingLogs()
    {
        return $this->hasMany(PrintingLog::class);
    }
}
