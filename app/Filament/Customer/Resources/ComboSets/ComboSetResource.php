<?php

namespace App\Filament\Customer\Resources\ComboSets;

use App\Filament\Customer\Resources\ComboSets\Pages\CreateComboSet;
use App\Filament\Customer\Resources\ComboSets\Pages\EditComboSet;
use App\Filament\Customer\Resources\ComboSets\Pages\ListComboSets;
use App\Filament\Customer\Resources\Items\ItemResource;
use App\Models\Item;
use App\Models\ItemPackagingSet;
use App\Services\ItemPackagingService;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ComboSetResource extends Resource
{
    protected static ?string $model = ItemPackagingSet::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Items';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationLabel = 'Unit & Packaging';

    protected static ?int $navigationSort = 25;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereHas('item.outlets', fn (Builder $query) => $query->where('company_id', Auth::user()->staff->company_id));
    }

    public static function canViewAny(): bool
    {
        return ItemResource::canViewAny();
    }

    public static function canCreate(): bool
    {
        return ItemResource::canCreate();
    }

    public static function canEdit(Model $record): bool
    {
        return ItemResource::canEdit($record->item);
    }

    public static function canDelete(Model $record): bool
    {
        return ItemResource::canDelete($record->item);
    }

    public static function canDeleteAny(): bool
    {
        return ItemResource::canDeleteAny();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Combo set')
                    ->description('Choose the saved product sold as this combo, then define one required selection group.')
                    ->columns(2)
                    ->schema([
                        Select::make('item_id')
                            ->label('Combo product')
                            ->helperText('This product keeps its own selling price.')
                            ->options(fn (): array => self::availableItems())
                            ->required()
                            ->searchable()
                            ->preload()
                            ->disabledOn('edit')
                            ->dehydrated(),

                        TextInput::make('name')
                            ->label('Set name')
                            ->placeholder('e.g. Choose a drink')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('selection_count')
                            ->label('Selections required')
                            ->integer()
                            ->minValue(1)
                            ->required(),
                    ]),

                Section::make('Saved item choices')
                    ->description('Customers will choose from these saved items when this combo is sold.')
                    ->schema([
                        Repeater::make('choices')
                            ->relationship()
                            ->defaultItems(0)
                            ->addActionLabel('Add saved item')
                            ->minItems(1)
                            ->table([
                                TableColumn::make('Saved item')->markAsRequired(),
                            ])
                            ->schema([
                                Select::make('unit_item_id')
                                    ->label('Saved item')
                                    ->options(fn (): array => self::availableItems(false))
                                    ->required()
                                    ->distinct()
                                    ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                                    ->searchable()
                                    ->preload(),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('item.name')
                    ->label('Combo product')
                    ->searchable(),
                TextColumn::make('name')
                    ->label('Set name')
                    ->searchable(),
                TextColumn::make('selection_count')
                    ->label('Selections required'),
                TextColumn::make('choices_count')
                    ->label('Saved items')
                    ->counts('choices'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function validateSet(array $data, ?ItemPackagingSet $editing = null): void
    {
        $item = Item::query()->findOrFail($data['item_id']);

        if (! $item->outlets()->where('company_id', Auth::user()->staff->company_id)->exists()) {
            throw ValidationException::withMessages([
                'item_id' => 'Choose a saved item from your company.',
            ]);
        }

        $sets = $item->packagingSets()
            ->with('choices')
            ->get()
            ->reject(fn (ItemPackagingSet $set): bool => $editing?->is($set) ?? false)
            ->map(fn (ItemPackagingSet $set): array => [
                'id' => $set->id,
                'name' => $set->name,
                'selection_count' => $set->selection_count,
                'choices' => $set->choices->map(fn ($choice): array => [
                    'id' => $choice->id,
                    'unit_item_id' => $choice->unit_item_id,
                ])->all(),
            ])
            ->push([
                'id' => $editing?->id,
                'name' => $data['name'],
                'selection_count' => $data['selection_count'],
                'choices' => collect($data['choices'] ?? [])
                    ->map(fn (array $choice): array => [
                        'id' => $choice['id'] ?? null,
                        'unit_item_id' => $choice['unit_item_id'] ?? null,
                    ])
                    ->all(),
            ]);

        app(ItemPackagingService::class)->validate($item, $sets->all());
    }

    public static function availableItems(bool $includeComboProducts = true): array
    {
        return Item::query()
            ->where('variants_enabled', false)
            ->when(! $includeComboProducts, fn (Builder $query) => $query->where('packaging_enabled', false))
            ->whereHas('outlets', fn (Builder $query) => $query->where('company_id', Auth::user()->staff->company_id))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListComboSets::route('/'),
            'create' => CreateComboSet::route('/create'),
            'edit' => EditComboSet::route('/{record}/edit'),
        ];
    }
}
