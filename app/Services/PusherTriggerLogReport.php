<?php

namespace App\Services;

use App\Models\PusherTriggerLog;
use Illuminate\Support\Carbon;

/**
 * A plain-text report of one pusher trigger log, for pasting into a chat or
 * ticket when debugging: what was triggered and how it went, then what the
 * broadcast carried against the record as the server has it now, which fields
 * differ, and the full payload and server row.
 */
class PusherTriggerLogReport
{
    public static function forLog(PusherTriggerLog $log, ?PusherTriggerComparison $comparison = null): string
    {
        $comparison ??= new PusherTriggerComparison;
        $result = $comparison->compare($log);

        $lines = [
            'PUSHER TRIGGER LOG',
            'Generated: '.self::time(now()).' ('.config('app.timezone').', '.config('app.env').')',
            '',
            'Time:      '.self::time($log->created_at),
            "Event:     {$log->event_name}",
            "Class:     {$log->event_class}",
            "Category:  {$log->category}",
            'Status:    '.(PusherTriggerLog::statusLabels()[$log->status] ?? $log->status)." ({$log->status})",
        ];

        if (filled($log->error_class) || filled($log->error_message)) {
            $lines[] = 'Error:     '.trim(($log->error_class ? $log->error_class.': ' : '').$log->error_message);
        }

        $channels = (array) $log->channels;
        $lines[] = sprintf('Channels:  %d%s', count($channels), $channels === [] ? '' : ' ('.implode(', ', $channels).')');
        $lines[] = 'Payload:   '.($log->payload_bytes ? number_format((int) $log->payload_bytes).' bytes' : '-');
        $lines[] = 'Duplicate: '.($log->is_duplicate
            ? 'yes, of the trigger at '.self::time($log->duplicateOf?->created_at).' ('.($log->duplicate_of_id ?? '-').')'
            : 'no');

        if ($result['status'] !== PusherTriggerComparison::STATUS_UNSUPPORTED) {
            array_push($lines, '', ...self::comparisonLines($result));
        }

        $lines[] = '';
        $lines[] = 'PAYLOAD SENT';
        $lines[] = self::json($log->payload);

        if ($result['current'] !== null) {
            $lines[] = '';
            $lines[] = 'SERVER ROW NOW';
            $lines[] = self::json($result['current']);
        }

        return implode("\n", $lines)."\n";
    }

    /**
     * @param  array<string, mixed>  $result
     * @return array<int, string>
     */
    private static function comparisonLines(array $result): array
    {
        $lines = [
            'BROADCAST VS SERVER ROW NOW',
            "Record: {$result['model']} ".($result['model_id'] ?? '-').'   Event: '.($result['event'] ?? '-'),
            'The server row is as of this report, not as of the broadcast: a difference means the record changed since, or the broadcast was wrong.',
        ];

        if (filled($result['message'])) {
            $lines[] = $result['message'];
        }

        if ($result['rows'] === []) {
            return $lines;
        }

        $differing = array_filter($result['rows'], fn (array $row): bool => $row['differs']);

        $lines[] = sprintf('%d of %d fields differ.', count($differing), count($result['rows']));

        if ($differing !== []) {
            $lines[] = 'Fields that differ (server row now -> broadcast):';

            foreach ($differing as $row) {
                $lines[] = sprintf('  - %s: %s -> %s', $row['field'], $row['existing'] ?? '-', $row['received'] ?? '-');
            }
        }

        $oneSided = array_filter($result['rows'], fn (array $row): bool => $row['existing'] === null || $row['received'] === null);

        if ($oneSided !== []) {
            $lines[] = 'Fields on one side only (relations loaded when the event fired may not appear on the server side):';

            foreach ($oneSided as $row) {
                $lines[] = $row['existing'] === null
                    ? "  - {$row['field']}: only in the broadcast"
                    : "  - {$row['field']}: only on the server row";
            }
        }

        return $lines;
    }

    private static function time(mixed $value): string
    {
        return $value ? Carbon::parse($value)->format('Y-m-d H:i:s.v') : '-';
    }

    private static function json(mixed $value): string
    {
        return (string) json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
    }
}
