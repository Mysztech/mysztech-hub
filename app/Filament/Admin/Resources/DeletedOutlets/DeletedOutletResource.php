<?php

namespace App\Filament\Admin\Resources\DeletedOutlets;

use App\Filament\Admin\Resources\DeletedOutlets\Pages\ListDeletedOutlets;
use App\Models\Company;
use App\Models\Outlet;
use App\Services\OutletRestoreService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Spatie\DeletedModels\Models\DeletedModel;
use Throwable;

class DeletedOutletResource extends Resource
{
    protected static ?string $model = DeletedModel::class;

    protected static ?string $slug = 'deleted-outlets';

    protected static ?string $modelLabel = 'deleted outlet';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-archive-box-arrow-down';

    protected static ?string $navigationLabel = 'Deleted Outlets';

    protected static ?int $navigationSort = 20;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('model', (new Outlet)->getMorphClass());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('outlet_name')
                    ->label('Outlet')
                    ->state(fn(DeletedModel $record) => $record->value('name'))
                    ->searchable(query: fn(Builder $query, string $search) => $query->whereLike('values->name', '%' . $search . '%')),
                TextColumn::make('company')
                    ->label('Company')
                    ->state(fn(DeletedModel $record) => Company::withoutGlobalScopes()->find($record->value('company_id'))?->name)
                    ->placeholder('Company deleted'),
                TextColumn::make('address')
                    ->state(fn(DeletedModel $record) => $record->value('address'))
                    ->wrap()
                    ->limit(50),
                TextColumn::make('created_at')
                    ->label('Deleted At')
                    ->dateTime('d/m/Y h:i A')
                    ->sortable(),
            ])
            ->recordActions([
                static::restoreAction(),
            ]);
    }

    protected static function restoreAction(): Action
    {
        return Action::make('restore')
            ->label('Restore')
            ->icon('heroicon-o-arrow-uturn-left')
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading(fn(DeletedModel $record) => 'Restore ' . $record->value('name'))
            ->modalDescription(function (DeletedModel $record, OutletRestoreService $service) {
                $counts = $service->preview($record);

                return new HtmlString(
                    'This brings back the outlet, plus:'
                    . '<ul class="mt-2 list-disc pl-5 space-y-1">'
                    . '<li><span class="font-medium">POS devices:</span> ' . e((string) $counts['pos_devices']) . '</li>'
                    . '<li><span class="font-medium">Links to items, staff, taxes, discounts, payment types, etc.:</span> ' . e((string) $counts['relationships']) . '</li>'
                    . '</ul>'
                    . '<p class="mt-3">Receipts, sales, shifts, pages, order options, printer settings and other outlet data '
                    . 'were deleted in bulk and were not kept, so they are not restored. Recover those from a database backup.</p>'
                );
            })
            ->modalSubmitActionLabel('Restore outlet')
            ->action(function (DeletedModel $record, OutletRestoreService $service) {
                try {
                    $result = $service->restore($record);
                } catch (Throwable $e) {
                    Notification::make()
                        ->title('Outlet was not restored')
                        ->body($e->getPrevious()?->getMessage() ?? $e->getMessage())
                        ->danger()
                        ->send();

                    return;
                }

                $notification = Notification::make()
                    ->title('Outlet restored')
                    ->body(
                        $result['pos_devices'] . ' POS device(s) and '
                            . $result['relationships'] . ' link(s) restored.'
                            . ($result['skipped'] ? ' Could not restore: ' . implode('; ', $result['skipped']) . '.' : '')
                    );

                ($result['skipped'] ? $notification->warning() : $notification->success())->send();
            });
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDeletedOutlets::route('/'),
        ];
    }
}
