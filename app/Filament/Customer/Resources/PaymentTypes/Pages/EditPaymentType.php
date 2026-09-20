<?php

namespace App\Filament\Customer\Resources\PaymentTypes\Pages;

use App\Enums\PaymentTypeCategoryEnum;
use App\Filament\Customer\Resources\PaymentTypes\PaymentTypeResource;
use App\Support\DeletionImpact;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPaymentType extends EditRecord
{
    protected static string $resource = PaymentTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->modalContent(fn ($record) => DeletionImpact::view($record, [
                    'g0' => [
                        'label' => 'Payment type data',
                        'relations' => [
                            'Receipts using this payment type' => 'receipts',
                        ],
                    ],
                    'g1' => [
                        'label' => 'Links to this payment type',
                        'note' => 'Only the link is removed. The outlets themselves are kept.',
                        'relations' => [
                            'Outlets' => 'outlets',
                        ],
                    ],
                ]))
                ->hidden(fn ($record) => $record->payment_type_category == PaymentTypeCategoryEnum::Cash()->value)
                ->successNotificationTitle('Payment type deleted')
                ->requiresConfirmation()
                ->modalHeading(fn ($record) => 'Delete '.$record->name.' payment type')
                ->modalIcon('heroicon-o-trash')
                ->icon('heroicon-o-trash')
                ->label('Delete payment type')
                ->modalDescription('Are you sure you\'d like to delete this payment type? This cannot be undone.')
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
        return 'Payment type updated';
    }
}
