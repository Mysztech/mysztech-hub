<?php

namespace App\Filament\Customer\Resources\PredefinedOrders\Pages;

use App\Filament\Customer\Resources\PredefinedOrders\PredefinedOrderResource;
use App\Models\Outlet;
use App\Support\DeletionImpact;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\Width;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;

class ListPredefinedOrders extends ListRecords
{
    protected static string $resource = PredefinedOrderResource::class;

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
        return 'Open orders for '.$this->getOutletName();
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->icon('heroicon-o-plus')
                ->closeModalByClickingAway(false)
                ->successNotificationTitle('Open order created')
                ->modalWidth(Width::Large)
                ->schema([
                    TextInput::make('name')->required()->label('Name')
                        ->placeholder('Ex: 001'),
                    TextInput::make('remarks')
                        ->placeholder('Ex: Remarks'),
                ])->mutateDataUsing(function (array $data) {
                    $data['outlet_id'] = $this->outletId;

                    return $data;
                }),
        ];
    }

    protected function getTableQuery(): ?Builder
    {
        return static::getResource()::getEloquentQuery()->where('outlet_id', $this->outletId)->where('is_custom', false)->orderBy('order_column');
    }

    public function table(Table $table): Table
    {
        $res = static::getResource();

        return $res::table($table)

            ->reorderable('order_column')
            ->actions([
                EditAction::make()
                    ->modalWidth(Width::Large)
                    ->successNotificationTitle('Open order updated')
                    ->schema([
                        TextInput::make('name')->required()->label('Name')
                            ->placeholder('Ex: Table 1'),
                        TextInput::make('remarks')
                            ->placeholder('Ex: Remarks'),
                    ]),
                DeleteAction::make()
                    ->modalContent(fn ($record) => DeletionImpact::view($record, [
                        'g0' => ['label' => 'Open order data', 'relations' => ['Sales using this open order' => 'sales']],
                    ]))
                    ->successNotificationTitle('Open order deleted')
                    ->requiresConfirmation()
                    ->modalHeading(fn ($record) => 'Delete '.$record->name.' open order')
                    ->modalIcon('heroicon-o-trash')
                    ->modalDescription('Are you sure you\'d like to delete this open order? This cannot be undone.')
                    ->modalSubmitActionLabel('Yes, delete it'),
            ]);
    }
}
