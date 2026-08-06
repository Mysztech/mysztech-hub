<?php

namespace App\Filament\Customer\Resources\Suppliers;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\CheckboxList;
use Filament\Actions\EditAction;
use App\Filament\Customer\Resources\Suppliers\Pages\ListSuppliers;
use App\Filament\Customer\Resources\Suppliers\Pages\CreateSupplier;
use App\Filament\Customer\Resources\Suppliers\Pages\EditSupplier;
use App\Enums\SupplierPaymentType;
use App\Filament\Customer\Resources\SupplierResource\Pages;
use App\Models\Supplier;
use Filament\Forms;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SupplierResource extends Resource
{
    protected static ?string $model = Supplier::class;
    protected static string | \UnitEnum | null $navigationGroup = 'Inventory';
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-archive-box';
    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Supplier Details')->schema([
                TextInput::make('name')
                    ->required()
                    ->placeholder('Ex: John Doe')
                    ->maxLength(120),

                TextInput::make('business_registration_no')
                    ->label('Business Registration No')
                    ->required()
                    ->placeholder('Ex: BRN123456')
                    ->maxLength(100),

                TextInput::make('email')
                    ->email()
                    ->required()
                    ->placeholder('Ex: email@example.com')
                    ->maxLength(120),
                TextInput::make('phone_no')
                    ->tel()
                    ->required()
                    ->placeholder('Ex: 0123456789')
                    ->maxLength(60),

                Select::make('type')
                    ->options(SupplierPaymentType::toArray())
                    ->required()
                    ->native(false),

                Textarea::make('full_address')->label('Address')
                    ->columnSpanFull()
                    ->autosize()
                    ->placeholder('Ex: 123 Main St, City, State ZIP Code')
                    ->maxLength(555),

                Textarea::make('description')
                    ->columnSpanFull()
                    ->autosize()
                    ->rows(3),
            ])->columns(2),

            Section::make('Outlets')->schema([
                CheckboxList::make('outlets')
                    ->columnSpanFull()
                    ->columns(3)
                    ->relationship('outlets', 'name')
                    ->searchable()
                    ->bulkToggleable()
                    ->selectAllAction(
                        fn($action) => $action->label('Select all outlets'),
                    )
                    ->required(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('no')
                    ->label('No.')
                    ->rowIndex(),
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->limit(40)
                    ->alignCenter()
                    ->toggleable(),
                TextColumn::make('phone_no')
                    ->label('Phone No')
                    ->alignCenter()
                    ->toggleable(),
                TextColumn::make('outlets.name')
                    ->label('Outlets')
                    ->badge()
                    ->toggleable(),
                // TextColumn::make('inventories_count')
                //     ->label('Inventory Items')
                //     ->counts('inventories')
                //     ->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->filters([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSuppliers::route('/'),
            'create' => CreateSupplier::route('/create'),
            'edit' => EditSupplier::route('/{record}/edit'),
        ];
    }
}
