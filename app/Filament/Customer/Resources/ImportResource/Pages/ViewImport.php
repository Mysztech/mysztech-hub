<?php

namespace App\Filament\Customer\Resources\ImportResource\Pages;

use App\Filament\Customer\Resources\ImportResource;
use Carbon\Carbon;
use Filament\Actions;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ViewImport extends ViewRecord
{
    protected static string $resource = ImportResource::class;

    public function getPollingInterval(): ?string
    {
        // Only poll if import is not completed yet
        if (! $this->record->completed_at) {
            return '3s';
        }

        return null;
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('download_failed')
                ->label('Download Failed Rows')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('danger')
                ->visible(fn () => $this->record->completed_at && $this->record->failedRows()->where('data->type', 'error')->exists())
                ->url(fn () => route('filament.imports.failed-rows.download', ['import' => $this->record]))
                ->openUrlInNewTab(),

            Actions\DeleteAction::make(),
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Import Information')
                    ->schema([
                        Grid::make(4)
                            ->schema([
                                TextEntry::make('id')
                                    ->label('Import ID'),

                                TextEntry::make('user.name')
                                    ->label('Uploaded By'),

                                TextEntry::make('importer')
                                    ->label('Import Type')
                                    ->formatStateUsing(function ($state) {
                                        $className = class_basename($state);

                                        return Str::of($className)->replace('Importer', '')->toString();
                                    })
                                    ->badge()
                                    ->color('info'),

                                TextEntry::make('status')
                                    ->label('Status')
                                    ->badge()
                                    ->getStateUsing(function ($record) {
                                        if ($record->completed_at) {
                                            $failedCount = $record->failedRows()->where('data->type', 'error')->count();
                                            if ($failedCount > 0 && $record->successful_rows === 0) {
                                                return 'Failed';
                                            }
                                            if ($failedCount > 0) {
                                                return 'Partial';
                                            }

                                            return 'Completed';
                                        }

                                        return 'Processing';
                                    })
                                    ->color(function ($record) {
                                        if (! $record->completed_at) {
                                            return 'warning';
                                        }
                                        $failedCount = $record->failedRows()->where('data->type', 'error')->count();
                                        if ($failedCount > 0 && $record->successful_rows === 0) {
                                            return 'danger';
                                        }
                                        if ($failedCount > 0) {
                                            return 'warning';
                                        }

                                        return 'success';
                                    }),
                            ]),

                        Grid::make(2)
                            ->schema([
                                TextEntry::make('file_name')
                                    ->label('File Name'),

                                TextEntry::make('file_path')
                                    ->label('File Path')
                                    ->copyable(),
                            ]),

                        Grid::make(3)
                            ->schema([
                                TextEntry::make('created_at')
                                    ->label('Started')
                                    ->dateTime('d/m/Y H:i:s'),

                                TextEntry::make('completed_at')
                                    ->label('Completed')
                                    ->dateTime('d/m/Y H:i:s')
                                    ->placeholder('Not completed')
                                    ->badge()
                                    ->color(fn ($state) => $state ? 'success' : 'warning'),

                                TextEntry::make('processing_time')
                                    ->label('Processing Time')
                                    ->getStateUsing(function ($record) {
                                        if (! $record->completed_at) {
                                            return 'Processing...';
                                        }

                                        $start = Carbon::parse($record->created_at);
                                        $end = Carbon::parse($record->completed_at);
                                        $diff = $start->diff($end);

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
                    ->schema([
                        Grid::make(5)
                            ->schema([
                                TextEntry::make('total_rows')
                                    ->label('Total Rows')
                                    ->badge()
                                    ->color('info'),

                                TextEntry::make('processed_rows')
                                    ->label('Processed')
                                    ->badge()
                                    ->color('warning'),

                                TextEntry::make('successful_rows')
                                    ->label('Success')
                                    ->badge()
                                    ->color('success'),

                                TextEntry::make('failed_rows_count')
                                    ->label('Failed')
                                    ->badge()
                                    ->color(fn ($state) => $state > 0 ? 'danger' : 'gray')
                                    ->getStateUsing(function ($record) {
                                        // Activity entries share the log table with errors; only type=error fails an import.
                                        return $record->failedRows()
                                            ->where('data->type', 'error')
                                            ->count();
                                    }),

                                TextEntry::make('success_rate')
                                    ->label('Success Rate')
                                    ->badge()
                                    ->color(function ($state) {
                                        $rate = floatval(str_replace('%', '', $state ?? '0'));
                                        if ($rate >= 90) {
                                            return 'success';
                                        }
                                        if ($rate >= 70) {
                                            return 'warning';
                                        }

                                        return 'danger';
                                    })
                                    ->getStateUsing(function ($record) {
                                        // Use processed_rows as denominator (not total_rows)
                                        if ($record->processed_rows == 0) {
                                            return '0%';
                                        }
                                        $rate = ($record->successful_rows / $record->processed_rows) * 100;

                                        return number_format($rate, 1).'%';
                                    }),
                            ]),
                    ]),

                Section::make('Import Log')
                    ->schema([
                        TextEntry::make('import_log')
                            ->label('')
                            ->getStateUsing(function ($record) {
                                $rows = $record->failedRows()->get();

                                if ($rows->isEmpty()) {
                                    return '<div class="p-4 bg-gray-50 border border-gray-200 rounded-lg text-gray-600">No import activity logged.</div>';
                                }

                                // Scrollable container with max height
                                $output = '<div class="max-h-96 overflow-y-auto space-y-3 pr-2">';
                                $count = $record->failedRows()->count();

                                foreach ($rows as $row) {
                                    $data = is_array($row->data) ? $row->data : json_decode($row->data, true);
                                    $type = $data['type'] ?? 'error';
                                    $validationError = $row->validation_error ?? '';

                                    // Determine styling based on type
                                    if ($type === 'created') {
                                        $borderColor = 'border-green-200';
                                        $bgColor = 'bg-green-50';
                                        $badgeColor = 'bg-green-600';
                                        $label = 'CREATED';
                                        $textColor = 'text-green-800';
                                    } elseif ($type === 'updated') {
                                        $borderColor = 'border-blue-200';
                                        $bgColor = 'bg-blue-50';
                                        $badgeColor = 'bg-blue-600';
                                        $label = 'UPDATED';
                                        $textColor = 'text-blue-800';
                                    } elseif ($type === 'warning') {
                                        $borderColor = 'border-yellow-200';
                                        $bgColor = 'bg-yellow-50';
                                        $badgeColor = 'bg-yellow-600';
                                        $label = 'WARNING';
                                        $textColor = 'text-yellow-800';
                                    } else {
                                        $borderColor = 'border-red-200';
                                        $bgColor = 'bg-red-50';
                                        $badgeColor = 'bg-red-600';
                                        $label = 'ERROR';
                                        $textColor = 'text-red-800';
                                    }

                                    $output .= '<div class="border '.$borderColor.' rounded-lg p-3 '.$bgColor.'">';
                                    $output .= '<div class="flex items-start gap-3">';
                                    $output .= '<span class="inline-block '.$badgeColor.' text-white text-xs font-bold rounded px-2 py-1">'.$label.'</span>';
                                    $output .= '<div class="flex-1 '.$textColor.' text-sm">';

                                    // Only show first line of message (item name) to avoid duplication
                                    $firstLine = explode("\n", $validationError)[0];
                                    $output .= htmlspecialchars($firstLine);

                                    // Show changes for updated items (field changes with old → new)
                                    if ($type === 'updated' && ! empty($data['changes'])) {
                                        $output .= '<div class="mt-2 pl-3 border-l-2 border-blue-300">';
                                        foreach ($data['changes'] as $field => $values) {
                                            $output .= '<div class="text-xs"><span class="font-medium">'.htmlspecialchars($field).':</span> ';
                                            $output .= '<span class="text-gray-500 line-through">'.htmlspecialchars($values['old'] ?? '').'</span>';
                                            $output .= ' → ';
                                            $output .= '<span class="font-medium">'.htmlspecialchars($values['new'] ?? '').'</span></div>';
                                        }
                                        $output .= '</div>';
                                    }

                                    // Show relationship changes (outlets, taxes, modifiers) - only if not already shown in fieldChanges
                                    if ($type === 'updated' && ! empty($data['relationship_changes'])) {
                                        $output .= '<div class="mt-2 pl-3 border-l-2 border-green-300">';
                                        foreach ($data['relationship_changes'] as $field => $value) {
                                            $output .= '<div class="text-xs"><span class="font-medium">'.htmlspecialchars($field).':</span> ';
                                            $output .= '<span class="text-green-600 font-medium">'.htmlspecialchars($value).'</span></div>';
                                        }
                                        $output .= '</div>';
                                    }

                                    $output .= '</div></div></div>';
                                }

                                $output .= '</div>';

                                return $output;
                            })
                            ->html()
                            ->columnSpanFull(),
                    ])
                    ->visible(fn ($record) => $record->completed_at !== null)
                    ->collapsible(),
            ]);
    }
}
