<?php

namespace App\Filament\Customer\Resources\Categories;

use Filament\Schemas\Schema;
use Filament\Actions\EditAction;
use Filament\Support\Enums\Width;
use Filament\Actions\DeleteAction;
use App\Filament\Customer\Resources\Categories\Pages\ListCategories;
use App\Filament\Customer\Resources\CategoryResource\Pages;
use App\Models\Category;
use Filament\Forms;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\CreateAction;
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
            ->components([]);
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
                EditAction::make()
                    ->modalWidth(Width::Small)
                    ->successNotificationTitle('Category updated')
                    ->schema([
                        TextInput::make('name')->required()->label('Name')
                            ->placeholder('Ex: Main Dish'),
                        ColorPicker::make('color')
                            ->required()
                            ->default('#ccc'),
                    ]),
                DeleteAction::make()
                    ->before(function ($action, $record) {
                        if ($record->items()->exists()) {
                            \Filament\Notifications\Notification::make()
                                ->title('Cannot Delete Category')
                                ->body('This category still has items assigned. Please remove or reassign them first.')
                                ->danger()
                                ->send();

                            $action->halt(); // Stop delete cleanly, keeps modal open but no deletion happens
                        }
                    })
                    ->successNotificationTitle('Category deleted')
                    ->requiresConfirmation()
                    ->modalHeading(fn($record) => 'Delete ' . $record->name . ' category')
                    ->modalIcon('heroicon-o-trash')
                    ->modalDescription('Are you sure you\'d like to delete this category? This cannot be undone.')
                    ->modalSubmitActionLabel('Yes, delete it'),
            ])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCategories::route('/'),
        ];
    }
}
