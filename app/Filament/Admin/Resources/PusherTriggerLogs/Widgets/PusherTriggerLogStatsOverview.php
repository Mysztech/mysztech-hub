<?php

namespace App\Filament\Admin\Resources\PusherTriggerLogs\Widgets;

use App\Models\PusherTriggerLog;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PusherTriggerLogStatsOverview extends BaseWidget
{
    protected static ?int $sort = 0;

    protected int|array|null $columns = 4;

    protected function getStats(): array
    {
        $total = PusherTriggerLog::query()->count();
        $duplicates = PusherTriggerLog::query()->where('is_duplicate', true)->count();
        $failed = PusherTriggerLog::query()->where('status', PusherTriggerLog::STATUS_FAILED)->count();

        $topCategory = PusherTriggerLog::query()
            ->selectRaw('category, COUNT(*) as count')
            ->groupBy('category')
            ->orderByDesc('count')
            ->first();

        return [
            Stat::make('Total Triggers (2 days)', number_format($total))
                ->description('Logs are retained for 2 days')
                ->descriptionIcon('heroicon-m-bolt')
                ->color('primary')
                ->icon('heroicon-o-signal'),

            Stat::make('Duplicate Triggers', number_format($duplicates))
                ->description($total > 0 ? number_format(($duplicates / $total) * 100, 1).'% of all triggers' : 'No triggers yet')
                ->descriptionIcon('heroicon-m-document-duplicate')
                ->color($duplicates > 0 ? 'warning' : 'success')
                ->icon('heroicon-o-document-duplicate'),

            Stat::make('Failed Pushes', number_format($failed))
                ->description($failed > 0 ? 'Pusher/Reverb rejected or could not be reached' : 'No failed pushes')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($failed > 0 ? 'danger' : 'success')
                ->icon('heroicon-o-exclamation-triangle'),

            Stat::make('Top Category', $topCategory?->category ?? 'N/A')
                ->description($topCategory ? number_format($topCategory->count).' trigger(s)' : 'No triggers yet')
                ->descriptionIcon('heroicon-m-chart-bar')
                ->color('info')
                ->icon('heroicon-o-tag'),
        ];
    }
}
