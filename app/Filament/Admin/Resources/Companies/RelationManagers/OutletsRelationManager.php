<?php

namespace App\Filament\Admin\Resources\Companies\RelationManagers;

use App\Models\Outlet;
use App\Services\OutletSalesResetService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class OutletsRelationManager extends RelationManager
{
    protected static string $relationship = 'outlets';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Name')
                    ->required()
                    ->columnSpanFull(),

                TextInput::make('phone_no')
                    ->label('Phone No.')
                    ->tel(),

                TextInput::make('postcode'),

                Textarea::make('address')
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('phone_no')
                    ->label('Phone No.')
                    ->searchable(),
                TextColumn::make('address')
                    ->wrap()
                    ->limit(50),
                TextColumn::make('created_at')
                    ->date('d/m/Y')
                    ->label('Created At')
                    ->sortable(),
            ])
            ->filters([])
            ->headerActions([])
            ->recordActions([
                // EditAction::make(),
                $this->viewSalesDataAction(),
                $this->resetSalesAction(),
            ])
            ->toolbarActions([]);
    }

    protected function viewSalesDataAction(): Action
    {
        return Action::make('viewSalesData')
            ->label('View')
            ->icon('heroicon-o-eye')
            ->color('gray')
            ->modalHeading(fn (Outlet $record) => 'Sales Data for '.$record->name)
            ->modalDescription(function (Outlet $record, OutletSalesResetService $service) {
                $counts = $service->preview($record);

                $labels = [
                    'receipts' => 'Receipts',
                    'sales' => 'Open/In-Progress Sales',
                    'sale_items' => 'Sale Items (of those sales)',
                    'shifts' => 'Shifts',
                    'cash_drawer_logs' => 'Cash Drawer Logs',
                    'print_receipt_cache' => 'Print Receipt Cache',
                    'deleted_sale_items' => 'Deleted Sale Item Records (audit log)',
                    'inventory_transactions' => 'Sale-Caused Inventory Transactions (stock will be reversed)',
                ];

                $items = collect($labels)
                    ->map(fn (string $label, string $key) => '<li><span class="font-medium">'.e($label).':</span> '.e((string) ($counts[$key] ?? 0)).'</li>')
                    ->implode('');

                return new HtmlString(
                    'This is what "Reset Sales" would delete or adjust for this outlet. Nothing has been changed yet.'
                    .'<ul class="mt-2 list-disc pl-5 space-y-1">'.$items.'</ul>'
                );
            })
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Close');
    }

    protected function resetSalesAction(): Action
    {
        return Action::make('resetSales')
            ->label('Reset Sales')
            ->icon('heroicon-o-arrow-path')
            ->color('danger')
            ->modalHeading(fn (Outlet $record) => 'Reset Sales for '.$record->name)
            ->modalDescription(
                'This will permanently delete all receipts, sales, shifts, cash drawer logs, print cache '
                    .'and voided-item history for this outlet, and reverse the stock quantities deducted by '
                    .'those sales. Non-sale stock movements (receiving, damage, stock count, transfer, other) '
                    .'are kept. This action cannot be undone.'
            )
            ->schema([
                TextInput::make('confirm_name')
                    ->label('Type the outlet name to confirm')
                    ->required(),
            ])
            ->action(function (Outlet $record, array $data, OutletSalesResetService $service) {
                if ($data['confirm_name'] !== $record->name) {
                    Notification::make()
                        ->title('Outlet name did not match')
                        ->body('Sales were not reset because the typed name did not match "'.$record->name.'".')
                        ->danger()
                        ->send();

                    return;
                }

                $service->reset($record);

                Notification::make()
                    ->title('Sales reset for '.$record->name)
                    ->success()
                    ->send();
            });
    }
}
