<?php

namespace App\Filament\Customer\Resources\PaymentTypes\Pages;

use Faker\Provider\ar_EG\Payment;
use Filament\Actions\DeleteAction;
use App\Enums\PaymentTypeCategoryEnum;
use Filament\Resources\Pages\EditRecord;
use App\Filament\Customer\Resources\PaymentTypes\PaymentTypeResource;

class EditPaymentType extends EditRecord
{
    protected static string $resource = PaymentTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->hidden(fn($record) => $record->payment_type_category == PaymentTypeCategoryEnum::Cash()->value)
                ->successNotificationTitle('Payment type deleted')
                ->requiresConfirmation()
                ->modalHeading(fn($record) => 'Delete ' . $record->name . ' payment type')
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
