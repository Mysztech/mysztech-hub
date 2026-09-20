<?php

namespace App\Filament\Customer\Resources\OrderOptions\Pages;

use App\Filament\Customer\Resources\OrderOptions\OrderOptionResource;
use App\Models\Outlet;
use App\Support\DeletionImpact;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\Width;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class ListOrderOptions extends ListRecords
{
    protected static string $resource = OrderOptionResource::class;

    public $outletId = null;

    public function mount(): void
    {
        $this->authorizeAccess();
        $this->loadDefaultActiveTab();
        $this->outletId = request()->outlet;
    }

    public function getOutletName(): string
    {
        $outlet = Outlet::find($this->outletId);

        if (! $outlet) {
            redirect($this->getResource()::getUrl('index'));

            return '';
        } else {
            return $outlet->name;
        }
    }

    public function getBreadcrumb(): ?string
    {
        return $this->getOutletName();
    }

    public function getHeading(): string|Htmlable
    {
        return $this->getOutletName();
    }

    public function getSubHeading(): string|Htmlable
    {
        return 'Order options for '.$this->getOutletName();
    }

    protected function getTableQuery(): ?Builder
    {
        return static::getResource()::getEloquentQuery()->where('outlet_id', $this->outletId)
            ->orderBy('order_column');
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->icon('heroicon-o-plus')
                ->closeModalByClickingAway(false)
                ->successNotificationTitle('Order option created')
                ->modalWidth(Width::Large)
                ->schema([
                    Hidden::make('outlet_id')
                        ->default($this->outletId),

                    Placeholder::make('outlet_name')->label('Outlet')
                        ->content(fn () => Outlet::find($this->outletId)?->name),

                    TextInput::make('name')->required()->label('Name')
                        ->placeholder('Ex: Walk In'),
                    // Section::make('Other Outlets')
                    //     ->description('Also create for other outlets')
                    //     ->collapsible()
                    //     ->collapsed()
                    //     ->schema([

                    //         Placeholder::make('outlet_status')
                    //             ->hiddenLabel()
                    //             ->hidden(Outlet::count() > 0)
                    //             ->content(new HtmlString('
                    //         <div class="flex flex-col justify-center items-center">
                    //             <h1 class="text-md font-bold text-gray-500">No outlet yet</h1>
                    //             <p class="text-gray-300">To create an outlet, go to Outlet > Outlets<p/>
                    //         </div>
                    //     ')),

                    //         CheckboxList::make('outlets')
                    //             ->options(Outlet::where('id', '!=', $this->outletId)->pluck('name', 'id'))
                    //             ->hiddenLabel()
                    //             ->selectAllAction(
                    //                 fn(Action $action) => $action->label('Select all outlets'),
                    //             )
                    //             ->bulkToggleable()
                    //             ->columns(2)
                    //             ->gridDirection('row')
                    //     ]),
                ])
                ->after(function ($record, $data) {
                    // if (count($data['outlets']) > 0) {
                    //     //if select other outlets
                    //     foreach ($data['outlets'] as $outlet) {
                    //         $orderOption = $record->replicate()->fill([
                    //             'outlet_id' => $outlet
                    //         ]);
                    //         $orderOption->save();
                    //     }
                    // }
                }),
        ];
    }

    public function table(Table $table): Table
    {
        $res = static::getResource();

        return $res::table($table)
            ->reorderable('order_column')
            ->actions([
                EditAction::make()
                    ->modalWidth(Width::Large)
                    ->successNotificationTitle('Order option updated')
                    ->schema([
                        TextInput::make('name')->required()->label('Name')
                            ->placeholder('Ex: Dine In'),
                    ]),
                DeleteAction::make()
                    ->modalContent(fn ($record) => DeletionImpact::view($record, [
                        'g0' => ['label' => 'Order option data', 'relations' => ['Sales using this order option' => 'sales']],
                        'g1' => ['label' => 'Links to this order option', 'note' => 'Only the link is removed. The taxes themselves are kept.', 'relations' => ['Taxes' => 'taxes']],
                    ]))
                    ->successNotificationTitle('Order option deleted')
                    ->requiresConfirmation()
                    ->modalHeading(fn ($record) => 'Delete '.$record->name.' order option')
                    ->modalIcon('heroicon-o-trash')
                    ->modalDescription('Are you sure you\'d like to delete this order option? This cannot be undone.')
                    ->modalSubmitActionLabel('Yes, delete it'),
            ]);
    }
}
