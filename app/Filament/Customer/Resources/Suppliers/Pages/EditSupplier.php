<?php

namespace App\Filament\Customer\Resources\Suppliers\Pages;

use App\Filament\Customer\Resources\Suppliers\SupplierResource;
use App\Support\DeletionImpact;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSupplier extends EditRecord
{
    protected static string $resource = SupplierResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->modalContent(fn ($record) => DeletionImpact::view($record, [
                    'g0' => [
                        'label' => 'Supplier data',
                        'relations' => [
                            'Inventories' => 'inventories',
                            'Inventory transactions' => 'inventoryTransactions',
                        ],
                    ],
                    'g1' => [
                        'label' => 'Links to this supplier',
                        'note' => 'Only the link is removed. The outlets themselves are kept.',
                        'relations' => [
                            'Outlets' => 'outlets',
                        ],
                    ],
                ])),
        ];
    }
}
