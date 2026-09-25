<?php

namespace App\Filament\Customer\Resources\Customers\Pages;

use App\Filament\Customer\Resources\Customers\CustomerResource;
use App\Support\DeletionImpact;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCustomer extends EditRecord
{
    protected static string $resource = CustomerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->modalContent(fn ($record) => DeletionImpact::view($record, [
                    'g0' => ['label' => 'Customer data', 'relations' => ['Receipts' => 'receipts']],
                ]))
                ->successNotificationTitle('Customer deleted')
                ->requiresConfirmation()
                ->modalHeading(fn ($record) => 'Delete '.$record->name.' customer')
                ->modalIcon('heroicon-o-trash')
                ->icon('heroicon-o-trash')
                ->label('Delete customer')
                ->modalDescription('Are you sure you\'d like to delete this customer? This cannot be undone.')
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
        return 'Customer updated';
    }
}
