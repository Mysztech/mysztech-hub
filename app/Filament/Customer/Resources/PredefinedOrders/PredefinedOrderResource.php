<?php

namespace App\Filament\Customer\Resources\PredefinedOrders;

use App\Enums\PermissionEnum;
use App\Filament\Customer\Resources\PredefinedOrders\Pages\ListPredefinedOrders;
use App\Filament\Customer\Resources\PredefinedOrders\Pages\OutletList;
use App\Models\PredefinedOrder;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class PredefinedOrderResource extends Resource
{
    protected static ?string $model = PredefinedOrder::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Outlet';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-bookmark';

    // rename
    protected static ?string $navigationLabel = 'Open Orders';

    protected static ?string $modelLabel = 'Open Orders';

    protected static ?string $slug = 'open-orders';

    public static function canAccess(): bool
    {
        return auth()->user()->can(PermissionEnum::EditGeneralSettings()->value);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->label('Name'),
                TextInput::make('remarks'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                IconColumn::make('is_occupied')
                    ->label('Occupied')
                    ->boolean(),
                TextColumn::make('sale.name')
                    ->label('Sale Name')
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('sale.running_number')
                    ->label('Running Number')
                    ->placeholder('-')
                    // Cast to text: a LIKE on an integer column errors on Postgres.
                    ->searchable(query: function ($query, string $search) {
                        $query->whereHas('sale', function ($q) use ($search) {
                            $q->whereRaw('CAST(running_number AS TEXT) LIKE ?', ["%{$search}%"]);
                        });
                    }),
                TextColumn::make('remarks')
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('table_name')
                    ->label('Table Name')
                    ->placeholder('-')
                    ->searchable(),
            ])
            ->filters([
                TernaryFilter::make('is_occupied')
                    ->label('Occupied')
                    ->placeholder('All')
                    ->trueLabel('Occupied')
                    ->falseLabel('Not occupied'),
            ])
            ->recordActions([])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => OutletList::route('/'),
            'list' => ListPredefinedOrders::route('/{outlet}/list'),
        ];
    }
}
