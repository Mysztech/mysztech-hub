<?php

namespace App\Filament\Customer\Resources\Outlets\Pages;

use App\Filament\Customer\Resources\Outlets\OutletResource;
use App\Models\Outlet;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\View\View;

class EditOutlet extends EditRecord
{
    protected static string $resource = OutletResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->successNotificationTitle('Outlet deleted')
                ->requiresConfirmation()
                ->modalHeading(fn ($record) => 'Delete '.$record->name.' outlet')
                ->modalIcon('heroicon-o-trash')
                ->icon('heroicon-o-trash')
                ->label('Delete outlet')
                ->modalDescription('Please review what will be deleted before you continue.')
                ->modalContent(fn (Outlet $record): View => view(
                    'filament.customer.outlets.delete-impact',
                    ['impact' => $this->getDeletionImpact($record)],
                ))
                ->modalSubmitActionLabel('Yes, delete it'),
            $this->getCancelFormAction(),
            $this->getSaveFormAction()->formId('form'),
        ];
    }

    /**
     * Records and outlet links removed together with the outlet, keyed by label.
     *
     * @return array{records: array<string, int>, links: array<string, int>}
     */
    protected function getDeletionImpact(Outlet $outlet): array
    {
        $groups = [
            'records' => [
                'Sales' => 'sales',
                'Receipts' => 'receipts',
                'Shifts' => 'shifts',
                'Timecards' => 'timecards',
                'POS devices' => 'posDevices',
                'Pages' => 'pages',
                'Open orders' => 'predefinedOrders',
                'Order options' => 'orderOptions',
                'Tables' => 'tables',
                'Table sections' => 'tableSections',
                'Printer settings' => 'printerSettings',
                'Receipt settings' => 'receiptSettings',
                'Slideshows' => 'slideshow',
            ],
            'links' => [
                'Items' => 'items',
                'Inventories' => 'inventories',
                'Staff' => 'staffs',
                'Suppliers' => 'suppliers',
                'Modifiers' => 'modifiers',
                'Variants' => 'variants',
                'Payment types' => 'paymentTypes',
                'Taxes' => 'taxes',
                'Discounts' => 'discounts',
            ],
        ];

        $impact = ['records' => [], 'links' => []];

        foreach ($groups as $group => $relations) {
            foreach ($relations as $label => $relation) {
                $count = $outlet->{$relation}()->withoutGlobalScopes()->count();

                if ($count > 0) {
                    $impact[$group][$label] = $count;
                }
            }
        }

        return $impact;
    }

    protected function getFormActions(): array
    {
        return [];
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Outlet updated';
    }
}
