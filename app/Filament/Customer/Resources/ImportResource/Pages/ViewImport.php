<?php

namespace App\Filament\Customer\Resources\ImportResource\Pages;

use App\Filament\Customer\Resources\ImportResource;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\Imports\Models\Import;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\TextSize;

class ViewImport extends ViewRecord
{
    protected static string $resource = ImportResource::class;

    /**
     * True while the import is still running, i.e. while this page should keep refreshing itself.
     */
    protected function isActive(): bool
    {
        return ! $this->record->completed_at
            && in_array($this->record->processing_status, ImportResource::ACTIVE_STATUSES, true);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('download_failed')
                ->label('Download Failed Rows')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('danger')
                ->visible(fn () => $this->isFinished() && ImportResource::failedRows($this->record)->exists())
                ->url(fn () => route('filament.imports.failed-rows.download', ['import' => $this->record]))
                ->openUrlInNewTab(),

            DeleteAction::make(),
        ];
    }

    protected function isFinished(): bool
    {
        return $this->record->completed_at
            || in_array($this->record->processing_status, ['completed', 'failed', 'cancelled'], true);
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Group::make([
                    Section::make('Import Information')
                        ->columnSpanFull()
                        ->schema([
                            Grid::make(4)
                                ->schema([
                                    TextEntry::make('id')
                                        ->label('Import ID'),

                                    TextEntry::make('user.name')
                                        ->label('Uploaded By'),

                                    TextEntry::make('importer')
                                        ->label('Import Type')
                                        ->formatStateUsing(fn ($state) => ImportResource::importerLabel($state))
                                        ->badge()
                                        ->color('info'),

                                    TextEntry::make('processing_status')
                                        ->label('Status')
                                        ->getStateUsing(fn (Import $record): string => ImportResource::statusOf($record))
                                        ->badge()
                                        ->color(fn (string $state): string => ImportResource::statusColor($state))
                                        ->formatStateUsing(fn (string $state): string => ImportResource::statusLabel($state))
                                        ->size(TextSize::Large),
                                ]),

                            Grid::make(2)
                                ->schema([
                                    TextEntry::make('file_name')
                                        ->label('File Name'),

                                    TextEntry::make('file_path')
                                        ->label('File Path')
                                        ->copyable()
                                        ->copyMessage('File path copied')
                                        ->copyMessageDuration(1500),
                                ]),

                            Grid::make(4)
                                ->schema([
                                    TextEntry::make('created_at')
                                        ->label('Started')
                                        ->dateTime('d/m/Y H:i:s'),

                                    TextEntry::make('processed_at')
                                        ->label('Processing Began')
                                        ->dateTime('d/m/Y H:i:s')
                                        ->placeholder('Not started')
                                        ->badge()
                                        ->color(fn ($state) => $state ? 'info' : 'gray'),

                                    TextEntry::make('completed_at')
                                        ->label('Completed')
                                        ->dateTime('d/m/Y H:i:s')
                                        ->placeholder('Not completed')
                                        ->badge()
                                        ->color(fn ($state) => $state ? 'success' : 'warning'),

                                    TextEntry::make('processing_time')
                                        ->label('Processing Time')
                                        ->getStateUsing(function (Import $record): string {
                                            if (! $record->completed_at) {
                                                return ImportResource::statusOf($record) === 'processing'
                                                    ? 'Processing...'
                                                    : 'Not started';
                                            }

                                            $diff = Carbon::parse($record->processed_at ?? $record->created_at)
                                                ->diff(Carbon::parse($record->completed_at));

                                            $parts = [];
                                            if ($diff->h > 0) {
                                                $parts[] = $diff->h.'h';
                                            }
                                            if ($diff->i > 0) {
                                                $parts[] = $diff->i.'m';
                                            }
                                            if ($diff->s > 0 || empty($parts)) {
                                                $parts[] = $diff->s.'s';
                                            }

                                            return implode(' ', $parts);
                                        }),
                                ]),
                        ]),

                    Section::make('Statistics')
                        ->columnSpanFull()
                        ->schema([
                            Grid::make(5)
                                ->schema([
                                    TextEntry::make('total_rows')
                                        ->label('Total Rows')
                                        ->badge()
                                        ->color('info')
                                        ->size(TextSize::Large),

                                    TextEntry::make('processed_rows')
                                        ->label('Processed')
                                        ->badge()
                                        ->color('warning')
                                        ->size(TextSize::Large)
                                        ->suffix(fn (Import $record) => $record->total_rows > 0
                                            ? ' ('.number_format(($record->processed_rows / $record->total_rows) * 100, 1).'%)'
                                            : ''),

                                    TextEntry::make('successful_rows')
                                        ->label('Success')
                                        ->badge()
                                        ->color('success')
                                        ->size(TextSize::Large),

                                    TextEntry::make('failed_rows_count')
                                        ->label('Failed')
                                        ->getStateUsing(fn (Import $record): int => $record->getFailedRowsCount())
                                        ->badge()
                                        ->color(fn ($state) => $state > 0 ? 'danger' : 'gray')
                                        ->size(TextSize::Large),

                                    TextEntry::make('success_rate')
                                        ->label('Success Rate')
                                        ->badge()
                                        ->color(function ($state) {
                                            $rate = floatval(str_replace('%', '', $state ?? '0'));

                                            return match (true) {
                                                $rate >= 90 => 'success',
                                                $rate >= 70 => 'warning',
                                                default => 'danger',
                                            };
                                        })
                                        ->size(TextSize::Large)
                                        ->getStateUsing(function (Import $record): string {
                                            // Processed rows, not total: an import still running has not reached every row yet.
                                            if ($record->processed_rows == 0) {
                                                return '0%';
                                            }

                                            return number_format(($record->successful_rows / $record->processed_rows) * 100, 1).'%';
                                        }),
                                ]),
                        ]),

                    Section::make('Failed Rows')
                        ->description('Every row that could not be imported, with the reason. Fix these in your file and import them again.')
                        ->columnSpanFull()
                        ->schema([
                            ViewEntry::make('failed_rows')
                                ->hiddenLabel()
                                ->view('filament.customer.resources.imports.failed-rows')
                                ->columnSpanFull(),
                        ])
                        ->visible(fn (Import $record): bool => $this->isFinished() && $record->getFailedRowsCount() > 0)
                        ->collapsible(),
                ])
                    // Filament refreshes a polled component in isolation, so one wrapper around every section
                    // keeps the statistics and the failed rows in step. It needs a key to be re-rendered, and
                    // the poll drops off by itself once the import has finished.
                    ->key('import-details')
                    ->columnSpanFull()
                    ->poll(fn (): ?string => $this->isActive() ? '3s' : null),
            ]);
    }
}
