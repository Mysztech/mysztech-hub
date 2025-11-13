<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class Timecard extends Model
{
    use HasFactory;
    use HasUlids;
    use KeepsDeletedModels;

    protected $fillable = [
        'id',
        'staff_id',
        'outlet_id',
        'shift_id',
        'clock_in',
        'clock_out',
        'total_hour',
        'created_at',
        'updated_at'
    ];
    
    public function Staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'staff_id');
    }

    public function Outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class, 'outlet_id');
    }

    public function Shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class, 'shift_id');
    }
    /**
     * Get the total hour attribute.
     *
     * @return Attribute
     */
    protected function totalHour(): Attribute
    {
        return Attribute::make(
            set: function ($value) {
                if ($this->clock_in == null || $this->clock_out == null) {
                    return null;
                }

                $start = Carbon::parse($this->clock_in);
                $end = Carbon::parse($this->clock_out);

                $totalHours = $start->diffInHours($end);
                return $totalHours;
            },
        );
    }

    protected function getHourValueAttribute(): ?string
    {
        if (is_null($this->total_hour)) {
            return null;
        }

        // Convert total_hour (decimal) to total seconds
        $totalSeconds = (int) round($this->total_hour * 3600);

        $hours = intdiv($totalSeconds, 3600);
        $minutes = intdiv($totalSeconds % 3600, 60);
        $seconds = $totalSeconds % 60;

        // If all are zero, return N/A
        if ($hours === 0 && $minutes === 0 && $seconds === 0) {
            return null;
        }

        $parts = [];

        // Append only non-zero parts
        if ($hours > 0) {
            $parts[] = "{$hours} hour" . ($hours > 1 ? 's' : '');
        }

        if ($minutes > 0) {
            $parts[] = "{$minutes} minute" . ($minutes > 1 ? 's' : '');
        }

        if ($seconds > 0) {
            $parts[] = "{$seconds} second" . ($seconds > 1 ? 's' : '');
        }

        if (empty($parts)) {

            return null;
        }
        return implode(' ', $parts);
    }
}
