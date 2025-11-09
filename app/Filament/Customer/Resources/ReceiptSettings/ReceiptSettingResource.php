<?php

namespace App\Filament\Customer\Resources\ReceiptSettings;

use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\EditAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use App\Filament\Customer\Resources\ReceiptSettings\Pages\ReceiptSettings;
use App\Filament\Customer\Resources\ReceiptSettingResource\Pages;
use App\Models\ReceiptSetting;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ReceiptSettingResource extends Resource
{
    protected static ?string $model = ReceiptSetting::class;

    protected static string | \UnitEnum | null $navigationGroup = 'Settings';
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-receipt-percent';

    protected static ?int $navigationSort = 40;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('emailed_logo')->searchable(),
                TextColumn::make('printed_logo')->searchable(),
                TextColumn::make('header')->searchable(),
                TextColumn::make('footer')->searchable(),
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
            'index' => ReceiptSettings::route('/'),
            // 'create' => Pages\CreateReceiptSetting::route('/create'),
            // 'index' => Pages\EditReceiptSetting::route('/'),
        ];
    }
}
