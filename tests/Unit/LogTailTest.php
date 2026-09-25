<?php

use App\Support\LogTail;

function makeLogFile(string $contents): string
{
    $path = tempnam(sys_get_temp_dir(), 'logtail');
    file_put_contents($path, $contents);

    return $path;
}

afterEach(function () {
    foreach (glob(sys_get_temp_dir().DIRECTORY_SEPARATOR.'logtail*') ?: [] as $file) {
        @unlink($file);
    }
});

test('it returns the last lines newest first and skips blank lines', function () {
    $path = makeLogFile("one\ntwo\n\nthree\nfour\n\n");

    expect(LogTail::lines($path, 3))->toBe(['four', 'three', 'two']);
});

test('it returns everything when the file is shorter than requested', function () {
    expect(LogTail::lines(makeLogFile("only\n"), 50))->toBe(['only']);
});

test('it returns null for a missing file', function () {
    expect(LogTail::lines(sys_get_temp_dir().'/logtail-does-not-exist.log', 10))->toBeNull();
});

test('it only scans the end of a large file and never returns a cut-off line', function () {
    // ~1.2MB, well past the 512KB scan window.
    $lines = array_map(fn (int $n) => "line-{$n}-".str_repeat('x', 40), range(1, 20000));
    $path = makeLogFile(implode("\n", $lines)."\n");

    $tail = LogTail::lines($path, 5);

    expect($tail)->toHaveCount(5)
        ->and($tail[0])->toStartWith('line-20000-')
        ->and($tail[4])->toStartWith('line-19996-');

    // Asking for more than fits in the window still yields whole lines only.
    $all = LogTail::lines($path, 100000);

    expect($all)->not->toBeEmpty()
        ->and(collect($all)->every(fn (string $line) => str_starts_with($line, 'line-') && str_ends_with($line, str_repeat('x', 40))))->toBeTrue();
});

test('it truncates very long lines', function () {
    $tail = LogTail::lines(makeLogFile(str_repeat('a', 5000)."\n"), 1);

    expect(mb_strlen($tail[0]))->toBeLessThanOrEqual(2000);
});
