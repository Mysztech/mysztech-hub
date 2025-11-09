<?php

namespace App\Filament\Customer\Resources\DepartmentPrinters;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\EditAction;
use Filament\Actions\BulkActionGroup;
use App\Filament\Customer\Resources\DepartmentPrinters\Pages\ListDepartmentPrinters;
use App\Filament\Customer\Resources\DepartmentPrinters\Pages\CreateDepartmentPrinter;
use App\Filament\Customer\Resources\DepartmentPrinters\Pages\EditDepartmentPrinter;
use Filament\Forms;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Resources\Resource;
use App\Models\DepartmentPrinter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Customer\Resources\DepartmentPrinterResource\Pages;
use Filament\Forms\Components\Select;
use App\Models\Category;
use App\Filament\Customer\Resources\DepartmentPrinterResource\RelationManagers;

class DepartmentPrinterResource extends Resource
{
    protected static ?string $model = DepartmentPrinter::class;

    protected static string | \UnitEnum | null $navigationGroup = 'Settings';
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-printer';

    protected static ?int $navigationSort = 50;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                //
                Section::make()
                    ->columns()
                    ->schema([
                        TextInput::make('name')
                            ->placeholder('Ex: Docket 1')
                            ->label('Name')
                            ->columnSpanFull(),

                        Select::make('categories')
                            ->columnSpanFull()
                            ->label('Categories')
                            ->multiple()
                            ->options(Category::all()->pluck('name', 'id'))
                            ->searchable()
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                //
                TextColumn::make('name')->searchable(),
            ])
            ->filters([])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([]),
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
            'index' => ListDepartmentPrinters::route('/'),
            'create' => CreateDepartmentPrinter::route('/create'),
            'edit' => EditDepartmentPrinter::route('/{record}/edit'),
        ];
    }
}
