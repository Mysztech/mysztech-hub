<?php

use App\Support\HourWindow;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Schema::dropIfExists('hour_window_rows');
    Schema::create('hour_window_rows', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->timestamp('created_at')->nullable();
    });

    foreach ([
        'before-window' => '2026-10-21 09:00:00',
        'evening-21' => '2026-10-21 22:30:00',
        'late-night-21' => '2026-10-21 23:59:00',
        'morning-22' => '2026-10-22 03:00:00',
        'edge-end-22' => '2026-10-22 08:00:00',
        'after-window-22' => '2026-10-22 12:00:00',
        'evening-22' => '2026-10-22 22:15:00',
        'early-morning-21' => '2026-10-21 01:00:00',
    ] as $id => $at) {
        DB::table('hour_window_rows')->insert(['id' => $id, 'created_at' => $at]);
    }
});

afterEach(function () {
    Schema::dropIfExists('hour_window_rows');
});

function hourWindowIds(?string $from, ?string $to, string $start, string $end): array
{
    $ids = HourWindow::apply(
        DB::table('hour_window_rows'),
        'created_at',
        Carbon::parse($start),
        Carbon::parse($end),
        $from,
        $to,
    )->pluck('id')->all();

    sort($ids);

    return $ids;
}

it('detects overnight windows', function () {
    expect(HourWindow::isOvernight('22:00', '08:00'))->toBeTrue()
        ->and(HourWindow::isOvernight('08:00', '22:00'))->toBeFalse()
        ->and(HourWindow::isOvernight('22:00', null))->toBeFalse()
        ->and(HourWindow::isOvernight(null, null))->toBeFalse();
});

it('covers D at From through D+1 at To for an overnight window', function () {
    expect(hourWindowIds('22:00:00', '08:00:00', '2026-10-21', '2026-10-21'))
        ->toBe(['edge-end-22', 'evening-21', 'late-night-21', 'morning-22']);
});

it('covers every night of a multi-day range with an overnight window', function () {
    expect(hourWindowIds('22:00:00', '08:00:00', '2026-10-21', '2026-10-22'))
        ->toBe(['edge-end-22', 'evening-21', 'evening-22', 'late-night-21', 'morning-22']);
});

it('keeps same-day windows working as before', function () {
    expect(hourWindowIds('08:00:00', '12:00:00', '2026-10-21', '2026-10-22'))
        ->toBe(['after-window-22', 'before-window', 'edge-end-22']);
});

it('filters on one-sided hours', function () {
    expect(hourWindowIds('22:00:00', null, '2026-10-21', '2026-10-21'))
        ->toBe(['evening-21', 'late-night-21'])
        ->and(hourWindowIds(null, '03:00:00', '2026-10-21', '2026-10-21'))
        ->toBe(['early-morning-21']);
});

it('applies only the date range without hours', function () {
    expect(hourWindowIds(null, null, '2026-10-22', '2026-10-22'))
        ->toBe(['after-window-22', 'edge-end-22', 'evening-22', 'morning-22']);
});

it('orders the hours of an overnight window chronologically', function () {
    expect(HourWindow::hours('22:00:00', '02:00:00'))->toBe([22, 23, 0, 1, 2])
        ->and(HourWindow::hours('08:00:00', '10:00:00'))->toBe([8, 9, 10])
        ->and(HourWindow::hours(null, null))->toBe(range(0, 23));
});
