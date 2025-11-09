<?php

namespace App\Filament\Customer\Resources\Variants;

    use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Actions\EditAction;
use App\Filament\Customer\Resources\Variants\Pages\ListVariants;
use App\Filament\Customer\Resources\Variants\Pages\CreateVariant;
use App\Filament\Customer\Resources\Variants\Pages\EditVariant;
use App\Filament\Customer\Resources\VariantResource\Pages;
use App\Models\Outlet;
use App\Models\Variant;
use App\Rules\UniqueBarcodeInCompany;
use Awcodes\TableRepeater\Components\TableRepeater;
use Awcodes\TableRepeater\Header;
use Filament\Forms;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Support\RawJs;
use Filament\Tables;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\Summarizers\Count;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class VariantResource extends Resource
{
    protected static ?string $model = Variant::class;

    protected static string | \UnitEnum | null $navigationGroup = 'Items';
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-swatch';

    private function generateCombinations($arrays, $index = 0)
    {
        // Base case: If the index exceeds the number of arrays, return an empty array
        if (!isset($arrays[$index])) {
            return [];
        }

        // Get the combinations from the remaining arrays recursively
        $subCombinations = $this->generateCombinations($arrays, $index + 1);

        $result = [];

        // Iterate through the current array
        foreach ($arrays[$index] as $value) {
            // If there are no subcombinations, just add the current value
            if (empty($subCombinations)) {
                $result[] = $value;
            } else {
                // Otherwise, concatenate the current value with each of the subcombinations
                foreach ($subCombinations as $subCombination) {
                    $result[] = $value . ' / ' . $subCombination;
                }
            }
        }

        return $result;
    }

    public static function form(Schema $schema): Schema
    {
        $instance = app(VariantResource::class);
        return $schema
            ->components([
                Section::make()
                    ->schema([
                        TextInput::make('name')
                            ->label('Name')
                            ->placeholder('Ex: Size / Material')
                            ->columnSpan(2)
                            ->required(),

                        Repeater::make('options')
                            ->schema([
                                TextInput::make('name')
                                    ->label('Option Name')
                                    ->required()
                                    ->placeholder('Ex: Size'),

                                Repeater::make('optionValues')
                                    ->simple(
                                        TextInput::make('Value')
                                            ->placeholder('Ex: L')
                                            ->live(debounce: 500),
                                    )->label('Option Values')
                                    ->required()
                                    ->reorderable(false)
                            ])
                            ->label('Options')
                            ->grid(3)
                            ->columnSpanFull()
                            ->reorderable(false)
                            ->afterStateUpdated(function ($get, $state, $set) use ($instance) {
                                // dd($get('variantOptions'),$state);

                                $labels = [];
                                $idx = 0;
                                foreach ($state as $value) {
                                    $options = $value['optionValues'];
                                    $options = array_map(fn($item) => $item['Value'], $options);
                                    $labels[$idx] = [];
                                    foreach ($options as $option) {
                                        $labels[$idx][] = $option;
                                    }
                                    $idx++;
                                }

                                $totalVar = array_sum(array_map(fn($item) => count(array_filter($item, fn($item) => !empty($item))), $labels));
                                $result = $instance->generateCombinations($labels);

                                ///create variant options
                                $varOpts = [];
                                foreach ($result as $res) {
                                    $id = uuid_create();
                                    $data = [
                                        'name' => $res,
                                        'price' => null,
                                        'cost' => null,
                                        'sku' => null,
                                        'barcode' => null,
                                    ];
                                    $varOpts[$id] = $data;
                                }

                                $set('variantOptions', $varOpts);
                            }),

                        Repeater::make('variantOptions')
                            ->relationship('variantOptions')
                            ->table([
                                TableColumn::make('name')->markAsRequired(),
                                TableColumn::make('price')->markAsRequired(),
                                TableColumn::make('cost'),
                                TableColumn::make('sku'),
                                TableColumn::make('barcode'),
                            ])
                            ->compact()
                            ->schema([
                                TextInput::make('name')
                                    ->columnSpan(1)
                                    ->required()
                                    ->placeholder('Ex: Small')
                                    ->label('Option name'),

                                TextInput::make('price')
                                    ->columnSpan(1)
                                    ->placeholder('0.00')
                                    ->mask(RawJs::make('$money($input)'))
                                    ->stripCharacters(',')
                                    ->numeric()
                                    ->suffix('MYR'),

                                TextInput::make('cost')
                                    ->columnSpan(1)
                                    ->placeholder('0.00')
                                    ->mask(RawJs::make('$money($input)'))
                                    ->stripCharacters(',')
                                    ->numeric()
                                    ->suffix('MYR'),

                                TextInput::make('sku')
                                    ->columnSpan(1)
                                    ->placeholder('SKU')
                                    ->label('SKU'),

                            ])
                            ->reorderable()
                            ->minItems(1)
                            ->columnSpan('full')
                            ->addAction(
                                fn($action) => $action
                                    ->icon('heroicon-o-plus')
                                    ->label('Add variant option'),
                            )
                            ->orderColumn('order_column'),

                    ]),

                Section::make('Outlets')
                    ->icon('fas-store')
                    ->collapsible()
                    ->schema([

                        Placeholder::make('outlet_status')
                            ->hiddenLabel()
                            ->hidden(Outlet::count() > 0)
                            ->content(new HtmlString('
                            <div class="flex flex-col justify-center items-center">
                                <h1 class="text-md font-bold text-gray-500">No outlet yet</h1>
                                <p class="text-gray-300">To create an outlet, go to Outlet > Outlets<p/>
                            </div>
                        ')),

                        CheckboxList::make('outlet_options')
                            ->relationship('outlets', 'name')
                            ->gridDirection('row')
                            ->required()
                            ->columnSpanFull()
                            ->columns(4)
                            ->hiddenLabel()
                            ->bulkToggleable()
                            ->searchable()
                            ->selectAllAction(
                                fn($action) => $action->label('Select all outlets'),
                            )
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
                    ->wrap()
                    ->searchable(),

                TextColumn::make('optionCount')
                    ->label('Total Variant Options'),

            ])
            ->filters([
                SelectFilter::make('Outlet')
                    ->relationship('outlets', 'name')
                    ->native(false)

            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListVariants::route('/'),
            'create' => CreateVariant::route('/create'),
            'edit' => EditVariant::route('/{record}/edit'),
        ];
    }
}
