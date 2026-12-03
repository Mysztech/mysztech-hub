<?php

namespace App\Models;

use App\Enums\CashManagementTypeEnum;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;


class CashManagement extends Model
{
    use HasFactory;
    use HasUlids;
    use KeepsDeletedModels;

    protected $fillable = [
        'id',
        'staff_id',
        'shift_id',
        'amount',
        'comment',
        'type',
        'cancelled_at',
        'cancelled_by',
        'created_at',
        'updated_at'
    ];

    protected $table = 'cash_managements';

    protected $casts = ['created_at' => 'datetime:d-m-Y h:i A'];

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'staff_id');
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class, 'shift_id');
    }

    public function getTypeLabelAttribute()
    {
        if ($this->type == CashManagementTypeEnum::SafeDrop()->value) {
            return CashManagementTypeEnum::SafeDrop()->label;
        }
        if ($this->type == CashManagementTypeEnum::PayOut()->value) {
            return CashManagementTypeEnum::PayOut()->label;
        }

        return CashManagementTypeEnum::PayIn()->label;
    }
}
