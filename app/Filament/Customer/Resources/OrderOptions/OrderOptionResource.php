<?php

namespace App\Filament\Customer\Resources\OrderOptions;

use Filament\Schemas\Schema;
use Filament\Actions\EditAction;
use App\Filament\Customer\Resources\OrderOptionResource\Pages;
use App\Filament\Customer\Resources\OrderOptions\Pages\ListOrderOptions;
use App\Filament\Customer\Resources\OrderOptions\Pages\OutletList;
use App\Models\OrderOption;
use App\Models\OrderOptionOutlet;
use Filament\Forms;
use Filament\Forms\Components\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Section;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OrderOptionResource extends Resource
{
    protected static ?string $model = OrderOption::class;

    protected static string | \UnitEnum | null $navigationGroup = 'Outlet';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-shopping-cart';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Name')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('isDefault')
                    ->label('')
                    ->formatStateUsing(fn ($state) => $state ? 'Default option' : null)
                    ->badge(),
            ])
            ->filters([])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => OutletList::route('/'),
            'list' => ListOrderOptions::route('/{outlet}/list'),
        ];
    }
}
