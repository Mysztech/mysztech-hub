<?php

namespace App\Filament\Customer\Resources\PrinterSettings;

use App\Enums\PaperWidthEnum;
use App\Enums\PrinterInterfaceEnum;
use App\Filament\Customer\Resources\PrinterSettings\Pages\CreatePrinterSetting;
use App\Filament\Customer\Resources\PrinterSettings\Pages\EditPrinterSetting;
use App\Filament\Customer\Resources\PrinterSettings\Pages\ListPrinterSettings;
use App\Models\Category;
use App\Models\PrinterSetting;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PrinterSettingResource extends Resource
{
    protected static ?string $model = PrinterSetting::class;

    protected static ?string $title = 'Department Printers';

    protected static ?string $modelLabel = 'Department Printers';

    protected static bool $shouldRegisterNavigation = false;

    protected static bool $discoverable = false;

    protected static string|\UnitEnum|null $navigationGroup = 'Settings';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-printer';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([

                Section::make()
                    ->columns(2)
                    ->schema([

                        TextInput::make('name')
                            ->placeholder('Ex: Printer 1')
                            ->label('Name'),
                        TextInput::make('model')
                            ->placeholder('Ex: Epson L360')
                            ->label('Model'),
                        Select::make('interface')
                            ->native(false)
                            ->options(PrinterInterfaceEnum::toArray())->label('Interface'),
                        TextInput::make('identifier_address')
                            ->placeholder('Ex: 1.1.1.1')
                            ->label('Identifier Address'),
                        Select::make('paper_width')
                            ->native(false)
                            ->options(PaperWidthEnum::toArray())
                            ->label('Paper Width'),
                        Group::make([
                            Toggle::make('print_receipt_bills')
                                ->label('Print Receipt Bills'),
                            Toggle::make('print_orders')
                                ->label('Print Orders'),
                            Toggle::make('automatically_print_receipt')
                                ->label('Automatically Print Receipt'),
                            Toggle::make('is_for_drawer')
                                ->label('Is For Drawer'),
                        ])
                            ->columnSpanFull()
                            ->columns(4),

                        Select::make('categories')
                            ->columnSpanFull()
                            ->label('Categories')
                            ->multiple()
                            ->options(Category::all()->pluck('name', 'id'))
                            ->searchable(),

                    ]),

            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('model')->searchable(),
                TextColumn::make('identifier_address')->searchable(),
                TextColumn::make('outlet.name')->searchable(),
            ])
            ->filters([])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPrinterSettings::route('/'),
            'create' => CreatePrinterSetting::route('/create'),
            'edit' => EditPrinterSetting::route('/{record}/edit'),
        ];
    }
}
