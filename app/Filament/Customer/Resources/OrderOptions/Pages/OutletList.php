<?php

namespace App\Filament\Customer\Resources\OrderOptions\Pages;

use App\Filament\Customer\Resources\OrderOptions\OrderOptionResource;
use App\Filament\Customer\Resources\OrderOptions\Pages\ListOrderOptions;
use App\Filament\Customer\Resources\Outlets\OutletResource;
use App\Filament\Customer\Resources\PredefinedOrders\PredefinedOrderResource;
use App\Models\Outlet;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\Page;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Forms\Form;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\MaxWidth;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

class OutletList extends ListRecords
{

    protected static string $resource = OrderOptionResource::class;
    public static ?string $breadcrumb = "Outlets";

    protected function getHeaderActions(): array
    {
        return [
            // CreateAction::make()
            //     ->icon('heroicon-o-plus')
            //     ->closeModalByClickingAway(false)
            //     ->successNotificationTitle('Order option created')
            //     ->modalWidth(MaxWidth::Large)
            //     ->form([
            //         TextInput::make('name')->required()->label('Name')
            //             ->placeholder('Ex: Walk In'),

            //         Section::make('Outlets')
            //             ->schema([

            //                 Placeholder::make('outlet_status')
            //                     ->hiddenLabel()
            //                     ->hidden(Outlet::count() > 0)
            //                     ->content(new HtmlString('
            //                 <div class="flex flex-col justify-center items-center">
            //                     <h1 class="text-md font-bold text-gray-500">No outlet yet</h1>
            //                     <p class="text-gray-300">To create an outlet, go to Outlet > Outlets<p/>
            //                 </div>
            //             ')),

            //                 CheckboxList::make('outlets')
            //                     ->options(Outlet::all()->pluck('name', 'id'))
            //                     ->required()
            //                     ->hiddenLabel()
            //                     ->selectAllAction(
            //                         fn (Action $action) => $action->label('Select all outlets'),
            //                     )
            //                     ->bulkToggleable()
            //                     ->columns(2)
            //                     ->gridDirection('row')

            //             ]),
            //     ])->after(function (array $data, Model $record) {
            //         //set first model
            //         $record->outlet_id = $data['outlets'][0];
            //         $record->save();

            //         if (count($data['outlets']) > 1) {
            //             $isFirst = true;
            //             foreach ($data['outlets'] as $outlet) {
            //                 if ($isFirst) {
            //                     //skip first model
            //                     $isFirst = false;
            //                     continue;
            //                 }
            //                 $orderOption = $record->replicate()->fill([
            //                     'outlet_id' => $outlet
            //                 ]);

            //                 $orderOption->save();
            //             }
            //         }
            //     }),
        ];
    }

    public function getSubHeading(): string|Htmlable
    {
        return 'Choose an outlet';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(OutletResource::getEloquentQuery())
            ->recordUrl(
                fn($record): string => ListOrderOptions::getUrl([$record->id]),
            )
            ->heading("Outlets")
            ->emptyStateHeading('No outlet')
            ->emptyStateDescription('To create an outlet, go to Outlet > Outlets')
            ->columns([
                TextColumn::make('no')
                    ->rowIndex(),
                TextColumn::make('name')
                    ->label('Outlet')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('description'),
                TextColumn::make('orderOptionCount')
                    ->label('Total Order Options'),
            ])
            ->filters([])
            ->recordActions([])
            ->toolbarActions([]);
    }
}
