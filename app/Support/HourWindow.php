<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Contracts\Database\Query\Builder;

/**
 * Applies the dashboard's date range + "From / To" time-of-day filter together.
 *
 * When From is later than To (e.g. 10 PM - 8 AM) the window crosses midnight:
 * for each selected day D it covers D at From through D+1 at To. Filtering on
 * time-of-day with AND (the old behaviour) can never match such a window.
 */
final class HourWindow
{
    /**
     * Normalise a TimePicker value (e.g. "22:00:00" or "2026-10-21 22:00:00") to H:i:s.
     */
    public static function normalize(mixed $time): ?string
    {
        if (empty($time)) {
            return null;
        }

        return Carbon::parse($time)->format('H:i:s');
    }

    public static function isOvernight(mixed $from, mixed $to): bool
    {
        $from = self::normalize($from);
        $to = self::normalize($to);

        return $from !== null && $to !== null && $from > $to;
    }

    /**
     * Seconds to subtract from created_at so an overnight window's morning part
     * falls on the same calendar date as the evening it belongs to.
     */
    public static function overnightShiftSeconds(mixed $to): int
    {
        return Carbon::parse(self::normalize($to))->secondsSinceMidnight() + 1;
    }

    /**
     * Hours (0-23) to chart, in chronological order, for an hourly view.
     *
     * @return array<int, int>
     */
    public static function hours(mixed $from, mixed $to): array
    {
        $startHour = $from ? (int) Carbon::parse($from)->format('H') : 0;
        $endHour = $to ? (int) Carbon::parse($to)->format('H') : 23;

        if ($startHour <= $endHour) {
            return range($startHour, $endHour);
        }

        return array_merge(range($startHour, 23), range(0, $endHour));
    }

    /**
     * Constrain $column to [$start, $end] (whole days) and the From/To time window.
     * With no $start/$end only the time-of-day window is applied.
     */
    public static function apply(
        Builder $query,
        string $column,
        ?Carbon $start,
        ?Carbon $end,
        mixed $from,
        mixed $to,
    ): Builder {
        $from = self::normalize($from);
        $to = self::normalize($to);

        $start = $start?->copy()->startOfDay();
        $end = $end?->copy()->endOfDay();

        if (! self::isOvernight($from, $to)) {
            if ($start && $end) {
                $query->whereBetween($column, [$start, $end]);
            }
            if ($from !== null) {
                $query->whereTime($column, '>=', $from);
            }
            if ($to !== null) {
                $query->whereTime($column, '<=', $to);
            }

            return $query;
        }

        if (! $start || ! $end) {
            return $query->where(fn ($q) => $q
                ->whereTime($column, '>=', $from)
                ->orWhereTime($column, '<=', $to));
        }

        return $query->where(fn ($q) => $q
            ->where(fn ($evening) => $evening
                ->whereBetween($column, [$start, $end])
                ->whereTime($column, '>=', $from))
            ->orWhere(fn ($morning) => $morning
                ->whereBetween($column, [$start->copy()->addDay(), $end->copy()->addDay()->endOfDay()])
                ->whereTime($column, '<=', $to)));
    }
}
