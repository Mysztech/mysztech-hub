<?php

namespace App\Filament\Customer\Resources\PredefinedOrders\Pages;

use App\Filament\Customer\Resources\Outlets\OutletResource;
use App\Filament\Customer\Resources\PredefinedOrders\PredefinedOrderResource;
use App\Filament\Customer\Resources\PredefinedOrders\Pages\ListPredefinedOrders;
use App\Models\Outlet;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\Page;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Filament\Forms\Form;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

class OutletList extends ListRecords
{

    protected static string $resource = PredefinedOrderResource::class;
    public static ?string $breadcrumb = "Outlets";

    public function getSubHeading(): string|Htmlable
    {
        return 'Choose an outlet';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(OutletResource::getEloquentQuery())
            ->recordUrl(
                fn($record): string => ListPredefinedOrders::getUrl([$record->id]),
            )
            ->heading("Outlets")
            ->emptyStateHeading('No outlet')
            ->emptyStateDescription('To create an outlet, go to Outlet > Outlets')
            ->columns([
                TextColumn::make('no')
                    ->rowIndex(),
                TextColumn::make('name')
                    ->label('Outlet Name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('description'),
                TextColumn::make('openOrderCount')
                    ->label('Total Open Orders'),
                ToggleColumn::make('is_enabled_open_order')
                    ->sortable()
                    ->label('Active'),
            ])
            ->filters([])
            ->recordActions([])
            ->toolbarActions([]);
    }
}
