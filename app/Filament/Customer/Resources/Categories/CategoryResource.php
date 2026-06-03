<?php

namespace App\Filament\Customer\Resources\Categories;

use Filament\Schemas\Schema;
use Filament\Actions\EditAction;
use App\Filament\Customer\Resources\Categories\Pages\EditCategory;
use App\Filament\Customer\Resources\Categories\Pages\ListCategories;
use App\Models\Category;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;
    protected static string | \UnitEnum | null $navigationGroup = 'Items';
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-squares-2x2';

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->label('Name')
                            ->placeholder('Ex: Main Dish'),
                        ColorPicker::make('color')
                            ->required()
                            ->default('#ccc'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('no')
                    ->rowIndex(),

                TextColumn::make('name')
                    ->grow()
                    ->searchable(),

                ColorColumn::make('color')
                    ->copyable()
                    ->copyMessage('Color code copied')
                    ->copyMessageDuration(1500)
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
            'index' => ListCategories::route('/'),
            // 'edit' => EditCategory::route('/{record}/edit'),
        ];
    }
}
