<?php

namespace App\Filament\Admin\Resources\StaffResource\Pages;

use App\Filament\Admin\Resources\StaffResource;
use App\Support\DeletionImpact;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditStaff extends EditRecord
{
    protected static string $resource = StaffResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->modalContent(fn ($record) => DeletionImpact::view($record, [
                    'g0' => [
                        'label' => 'Staff data',
                        'relations' => [
                            'Sales' => 'sales',
                            'Receipts' => 'receipts',
                            'Timecards' => 'timecards',
                            'Cash managements' => 'cashManagements',
                            'Shifts opened' => 'shiftsOpened',
                            'Shifts closed' => 'shiftsClosed',
                            'Inventory transactions' => 'inventoryTransactions',
                        ],
                    ],
                    'g1' => [
                        'label' => 'Links to this staff',
                        'note' => 'Only the link is removed. The outlets themselves are kept.',
                        'relations' => [
                            'Outlets' => 'outlets',
                        ],
                    ],
                ])),
        ];
    }
}
