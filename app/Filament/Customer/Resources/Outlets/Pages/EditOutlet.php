<?php

namespace App\Filament\Customer\Resources\Outlets\Pages;

use App\Filament\Customer\Resources\Outlets\OutletResource;
use App\Models\Outlet;
use App\Support\DeletionImpact;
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
                ->modalContent(fn (Outlet $record): View => DeletionImpact::view($record, [
                    'records' => [
                        'label' => 'Outlet data',
                        'relations' => [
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
                    ],
                    'links' => [
                        'label' => 'Links to this outlet',
                        'note' => 'Only the link to this outlet is removed. The items, staff, taxes, etc. themselves are kept.',
                        'relations' => [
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
                    ],
                ]))
                ->modalSubmitActionLabel('Yes, delete it'),
            $this->getCancelFormAction(),
            $this->getSaveFormAction()->formId('form'),
        ];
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
