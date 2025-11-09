<?php

namespace App\Filament\Customer\Resources\PaymentTypes;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use App\Filament\Customer\Resources\PaymentTypes\Pages\ListPaymentTypes;
use App\Filament\Customer\Resources\PaymentTypes\Pages\CreatePaymentType;
use App\Filament\Customer\Resources\PaymentTypes\Pages\EditPaymentType;
use Filament\Forms;
use Filament\Tables;
use App\Models\Outlet;
use Filament\Tables\Table;
use App\Models\PaymentType;
use Filament\Resources\Resource;
use Illuminate\Support\HtmlString;
use App\Enums\PaymentTypeCategoryEnum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\CheckboxList;
use App\Filament\Customer\Resources\PaymentTypeResource\Pages;
use Filament\Forms\Components\ToggleButtons;
use Filament\Tables\Columns\ToggleColumn;

class PaymentTypeResource extends Resource
{
    protected static ?string $model = PaymentType::class;
    protected static string | \UnitEnum | null $navigationGroup = 'Settings';
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-wallet';
    protected static ?int $navigationSort = 20;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([

            Section::make()
                ->schema([

                    Select::make('payment_type_category')
                        ->required()
                        ->native(false)
                        ->options([
                            PaymentTypeCategoryEnum::Card()->value => 'Card',
                            PaymentTypeCategoryEnum::Cheque()->value => 'Cheque',
                            PaymentTypeCategoryEnum::Other()->value => 'Other',
                        ])
                        ->label('Payment Type')
                        ->disabled(
                            fn($record) =>
                            $record && $record->payment_type_category == PaymentTypeCategoryEnum::Cash()->value
                        ),

                    TextInput::make('name')
                        ->required()
                        ->placeholder('Ex: Shopee E-Wallet')
                        ->label('Name')
                        ->disabled(
                            fn($record) =>
                            $record && $record->payment_type_category == PaymentTypeCategoryEnum::Cash()->value
                        ),

                    ToggleButtons::make('auto_rounding')
                        ->boolean()
                        ->required()
                        ->grouped()
                        ->label('Auto Rounding?'),
                ]),

            Section::make('Outlets')
                ->icon('fas-store')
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

                    CheckboxList::make('outlets')
                        ->hiddenLabel()
                        ->relationship('outlets', titleAttribute: 'name')
                        ->gridDirection('row')
                        ->searchable()
                        ->columnSpanFull()
                        ->required()
                        ->columns(4)
                        ->selectAllAction(
                            fn(Action $action) => $action->label('Select all outlets'),
                        )
                        ->bulkToggleable()
                    // ->disabled(
                    //     fn($record) =>
                    //     $record && $record->payment_type_category == PaymentTypeCategoryEnum::Cash()->value
                    // ),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('no')->rowIndex(),
                TextColumn::make('name')
                    ->sortable()
                    ->searchable()
                    ->grow()
                    ->wrap(),
                TextColumn::make('payment_type_category')
                    ->sortable()
                    ->label('Category')
                    ->formatStateUsing(fn($state) => PaymentTypeCategoryEnum::from($state)->label)
                    ->searchable(),
                ToggleColumn::make('auto_rounding')
                    ->sortable()
                    ->label('Auto Rounding'),
                TextColumn::make('outlets.name')
                    ->sortable()
                    ->placeholder('No outlet selected'),
            ])
            ->filters([
                SelectFilter::make('payment_type_category')
                    ->multiple()
                    ->label('Category')
                    ->options([
                        PaymentTypeCategoryEnum::Card()->value => 'Card',
                        PaymentTypeCategoryEnum::Cheque()->value => 'Cheque',
                        PaymentTypeCategoryEnum::Other()->value => 'Other',
                        PaymentTypeCategoryEnum::Cash()->value => 'Cash',
                    ]),

                SelectFilter::make('outlets')
                    ->relationship('outlets', 'name')
                    ->native(false),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible(fn($record) => true), // Always visible, including Cash
            ])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPaymentTypes::route('/'),
            'create' => CreatePaymentType::route('/create'),
            'edit' => EditPaymentType::route('/{record}/edit'),
        ];
    }
}
