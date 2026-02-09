<?php

namespace App\Filament\Customer\Resources\Features;

use App\Enums\PermissionEnum;
use App\Filament\Customer\Resources\Features\Pages\ListFeatures;
use App\Models\Feature;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class FeatureResource extends Resource
{
    protected static ?string $model = Feature::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Settings';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-star';

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                //
            ]);
    }

    public static function canAccess(): bool
    {
        return auth()->user()->can(PermissionEnum::EditGeneralSettings()->value);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                IconColumn::make('icon')
                    ->label('')
                    ->icon(fn (string $state) => $state),
                TextColumn::make('name')
                    ->description(fn ($record) => $record->description),

                ToggleColumn::make('is_active')
                    ->label('Active')
                    ->updateStateUsing(function ($state, Feature $record) {
                        $company = auth()->user()->staff->company;
                        $record->companies()->updateExistingPivot($company->id, ['is_active' => $state]);
                    })
                    ->getStateUsing(function (Feature $record) {
                        $company = auth()->user()->staff->company;
                        $pivot = $record->companies()->where('company_id', $company->id)->first();

                        return $pivot ? $pivot->pivot->is_active : false;
                    }),
            ])
            ->filters([
                //
            ])
            ->recordActions([])
            ->toolbarActions([])
            ->paginated(false);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFeatures::route('/'),
        ];
    }
}
