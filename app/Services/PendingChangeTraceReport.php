<?php

namespace App\Services;

use App\Models\PendingChangeTrace;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * A plain-text report of every trace event for one record and operation, for
 * pasting into a chat or ticket when debugging: the summary counts, then each
 * event oldest first with who sent it, what the server did, which fields
 * differed, and the stored row and payload where the trace kept them.
 */
class PendingChangeTraceReport
{
    /** Newest events kept when a record has more than this many. */
    public const MAX_EVENTS = 200;

    public static function forGroup(string $modelName, string $modelId, string $operation): string
    {
        $base = fn (): Builder => PendingChangeTrace::query()
            ->where('model_name', $modelName)
            ->where('model_id', $modelId)
            ->where('operation', $operation);

        $summary = $base()
            ->selectRaw('count(*) as times')
            ->selectRaw('count(distinct change_id) as distinct_changes')
            ->selectRaw('count(distinct batch_id) as batches')
            ->selectRaw('count(distinct token_id) as tokens')
            ->selectRaw('count(distinct pos_device_id) as pos_devices')
            ->selectRaw('min(created_at) as first_seen')
            ->selectRaw('max(created_at) as last_seen')
            ->first();

        $times = (int) ($summary?->times ?? 0);

        $outcomes = $base()
            ->selectRaw('outcome, count(*) as total')
            ->groupBy('outcome')
            ->orderByDesc('total')
            ->pluck('total', 'outcome');

        // Newest MAX_EVENTS, shown oldest first so a sequence reads in order.
        $events = $base()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(self::MAX_EVENTS)
            ->get()
            ->reverse()
            ->values();

        $lines = [
            'SYNC CHANGE TRACE REPORT',
            'Generated: '.self::time(now()).' ('.config('app.timezone').', '.config('app.env').')',
            '',
            "Record:    {$modelName} {$modelId}",
            "Operation: {$operation}",
            sprintf(
                'Reached the server %d time(s): %d distinct change id(s), %d batch(es), %d token(s), %d POS device id(s)',
                $times,
                (int) ($summary?->distinct_changes ?? 0),
                (int) ($summary?->batches ?? 0),
                (int) ($summary?->tokens ?? 0),
                (int) ($summary?->pos_devices ?? 0),
            ),
            'Outcomes:  '.($outcomes->isEmpty()
                ? 'none'
                : $outcomes->map(fn ($total, $outcome) => "{$outcome} x{$total}")->implode(', ')),
            'First seen: '.self::time($summary?->first_seen),
            'Last seen:  '.self::time($summary?->last_seen),
            '',
        ];

        if ($times > $events->count()) {
            $lines[] = sprintf('EVENTS (newest %d of %d, oldest first)', $events->count(), $times);
        } else {
            $lines[] = sprintf('EVENTS (%d, oldest first)', $events->count());
        }

        foreach ($events as $index => $event) {
            $lines[] = '';
            array_push($lines, ...self::eventLines($index + 1, $event));
        }

        return implode("\n", $lines)."\n";
    }

    /**
     * The same report for a single trace row, as shown in the row's View slide-over.
     */
    public static function forEvent(PendingChangeTrace $event): string
    {
        $lines = [
            'SYNC CHANGE TRACE',
            'Generated: '.self::time(now()).' ('.config('app.timezone').', '.config('app.env').')',
            '',
            "Record:    {$event->model_name} {$event->model_id}",
            "Operation: {$event->operation}",
            '',
            ...self::eventLines(null, $event),
        ];

        return implode("\n", $lines)."\n";
    }

    /**
     * @return array<int, string>
     */
    private static function eventLines(?int $number, PendingChangeTrace $event): array
    {
        $meta = (array) $event->meta;
        $label = PendingChangeTrace::outcomeLabels()[$event->outcome] ?? $event->outcome;

        $lines = [($number !== null ? "#{$number}  " : '').self::time($event->created_at)."  {$label} ({$event->outcome})"];

        $lines[] = '   change_id: '.($event->change_id ?? '-').'   batch_id: '.$event->batch_id;
        $lines[] = sprintf(
            '   token: %s (%s)   user: %s   company: %s   pos_device: %s   ip: %s',
            $event->token_id ?? '-',
            $event->token_name ?? '-',
            $event->user_id ?? '-',
            $event->company_id ?? '-',
            $event->pos_device_id ?? '-',
            $event->ip_address ?? '-',
        );

        if (filled($event->user_agent)) {
            $lines[] = '   user_agent: '.$event->user_agent;
        }

        if (filled($event->detail)) {
            $lines[] = '   detail: '.$event->detail;
        }

        if ($behind = $event->staleForHumans()) {
            $lines[] = "   updated_at was {$behind}";
        }

        if (filled($meta['timezoneHint'] ?? null)) {
            $lines[] = '   timezone: '.$meta['timezoneHint'];
        }

        $differing = array_filter($event->comparisonRows(), fn (array $row): bool => $row['differs']);

        if ($differing !== []) {
            $lines[] = '   fields that differ (server row -> received):';

            foreach ($differing as $row) {
                $lines[] = sprintf('     - %s: %s -> %s', $row['field'], $row['existing'] ?? '-', $row['received'] ?? '-');
            }
        }

        $context = array_diff_key($meta, array_flip(['existing', 'received', 'changedFields', 'timezoneHint']));

        if ($context !== []) {
            $lines[] = '   context: '.self::json($context);
        }

        if (isset($meta['existing'])) {
            $lines[] = '   server row before the change: '.self::json($meta['existing']);
        }

        if (isset($meta['received'])) {
            $lines[] = '   received from the device: '.self::json($meta['received']);
        }

        return $lines;
    }

    private static function time(mixed $value): string
    {
        return $value ? Carbon::parse($value)->format('Y-m-d H:i:s.v') : '-';
    }

    private static function json(mixed $value): string
    {
        return (string) json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
    }
}
