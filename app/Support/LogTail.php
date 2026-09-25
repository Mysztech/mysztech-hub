<?php

namespace App\Support;

/**
 * Reads the end of a (possibly huge) log file without loading all of it.
 */
class LogTail
{
    /**
     * How much of the end of the file to scan, in bytes. Enough for hundreds
     * of ordinary log lines; long stack traces simply mean fewer lines.
     */
    private const SCAN_BYTES = 512 * 1024;

    /**
     * Longest line kept, so one giant JSON context can't flood the page.
     */
    private const MAX_LINE_LENGTH = 2000;

    /**
     * The last $lines non-empty lines of the file, newest first.
     *
     * @return array<int, string>|null null when the file does not exist or is unreadable
     */
    public static function lines(string $path, int $lines): ?array
    {
        if (! is_file($path) || ! is_readable($path)) {
            return null;
        }

        $handle = fopen($path, 'rb');

        if ($handle === false) {
            return null;
        }

        try {
            $size = filesize($path) ?: 0;
            $offset = max(0, $size - self::SCAN_BYTES);

            fseek($handle, $offset);
            $chunk = (string) stream_get_contents($handle);
        } finally {
            fclose($handle);
        }

        $all = preg_split('/\r\n|\n|\r/', $chunk) ?: [];

        // When we started mid-file, the first line is almost certainly cut off.
        if ($offset > 0) {
            array_shift($all);
        }

        $all = array_values(array_filter($all, fn (string $line) => trim($line) !== ''));

        return array_map(
            fn (string $line) => mb_strimwidth($line, 0, self::MAX_LINE_LENGTH, '…'),
            array_reverse(array_slice($all, -max(1, $lines))),
        );
    }
}
