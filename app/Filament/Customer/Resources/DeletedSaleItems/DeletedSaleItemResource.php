<?php

namespace App\Filament\Customer\Resources\DeletedSaleItems;

use Filament\Schemas\Schema;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\Width;
use Filament\Schemas\Components\Section;
use App\Filament\Customer\Resources\DeletedSaleItems\Pages\ListDeletedSaleItems;
use App\Filament\Customer\Resources\DeletedSaleItemResource\Pages;
use App\Filament\Customer\Resources\DeletedSaleItemResource\RelationManagers;
use App\Models\DeletedSaleItem;
use Filament\Forms;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class DeletedSaleItemResource extends Resource
{
    protected static ?string $model = DeletedSaleItem::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-archive-box';

    protected static string | \UnitEnum | null $navigationGroup = 'Logs';

    protected static ?int $navigationSort = -99;

    //rename
    protected static ?string $navigationLabel = "Deleted Orders";
    protected static ?string $modelLabel = "Deleted Items In Open Orders";
    protected static ?string $slug = "deleted-items-in-open-orders";

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                //
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->poll('5s')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Deleted at')
                    ->sortable()
                    ->date('d-m-Y h:i A'),
                TextColumn::make('outlet_name')
                    ->label('Outlet')->sortable()->searchable(),
                TextColumn::make('pos_device_name')
                    ->label('Pos device')
                    ->formatStateUsing(function ($state, $record) {
                        return $state . ' - ' . ($record->pos_device_code ?? 'N/A');
                    })
                    ->sortable()->searchable(),
                TextColumn::make('order_number')->sortable()->searchable(),
                TextColumn::make('item_name')
                    ->label('Item')
                    ->formatStateUsing(function ($state, $record) {
                        return $state . ($record->item_sku !== null ? ' - ' . $record->item_sku : "N/A");
                    })
                    ->sortable()->searchable(),
                TextColumn::make('item_quantity')
                    ->label('Qty')->sortable()->searchable(),
                TextColumn::make('staff_name')
                    ->label('Staff')
                    ->sortable()
                    ->searchable(),
            ])
            ->filters([
                SelectFilter::make('pos_device_name')
                    ->multiple()
                    ->options(DeletedSaleItem::pluck('pos_device_name', 'pos_device_name')->toArray())
                    ->label('Pos device')
                    ->native(false),

                SelectFilter::make('outlet_name')
                    ->multiple()
                    ->options(DeletedSaleItem::pluck('outlet_name', 'outlet_name')->toArray())
                    ->label('Outlet')
                    ->native(false),

                SelectFilter::make('staff_name')
                    ->multiple()
                    ->options(DeletedSaleItem::pluck('staff_name', 'staff_name')->toArray())
                    ->label('Staff')
                    ->native(false),

                Filter::make('created_at')
                    ->schema([
                        DatePicker::make('deleted_from'),
                        DatePicker::make('deleted_until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['deleted_from'],
                                fn(Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                            )
                            ->when(
                                $data['deleted_until'],
                                fn(Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                            );
                    })
            ])
            ->recordActions([
                ViewAction::make()
                    ->slideOver()
                    ->modalWidth(Width::Medium)
                    ->schema([
                        TextEntry::make('order_number'),

                        TextEntry::make('staff_name')
                            ->label('Staff'),

                        TextEntry::make('created_at')
                            ->date('d-m-Y')
                            ->label('Date'),

                        TextEntry::make('created_at')
                            ->date('h:i A')
                            ->label('Time'),

                        Section::make('Item')
                            ->columns(2)
                            ->schema([
                                TextEntry::make('item_name')
                                    ->formatStateUsing(fn($state, $record) => $state . ' - ' . $record->item_sku)
                                    ->hiddenLabel(),

                                TextEntry::make('item_total_price')
                                    ->formatStateUsing(fn($state) => 'RM' . number_format($state, 2))
                                    ->hiddenLabel()
                                    ->alignEnd(),

                                TextEntry::make('item_quantity')
                                    ->formatStateUsing(fn($state, $record) => $state . ' x ' . number_format($record->item_price, 2))
                                    ->hiddenLabel(),
                            ]),
                    ]),
            ])
            ->toolbarActions([
                // Tables\Actions\BulkActionGroup::make([
                //     Tables\Actions\DeleteBulkAction::make(),
                // ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDeletedSaleItems::route('/'),
            // 'create' => Pages\CreateDeletedSaleItem::route('/create'),
            // 'edit' => Pages\EditDeletedSaleItem::route('/{record}/edit'),
        ];
    }
}
