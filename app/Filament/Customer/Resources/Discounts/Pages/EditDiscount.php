<?php

namespace App\Filament\Customer\Resources\Discounts\Pages;

use App\Filament\Customer\Resources\Discounts\DiscountResource;
use App\Support\DeletionImpact;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDiscount extends EditRecord
{
    protected static string $resource = DiscountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->modalContent(fn ($record) => DeletionImpact::view($record, [
                    'g0' => [
                        'label' => 'Links to this discount',
                        'note' => 'Only the link is removed. The outlets, items, etc. themselves are kept.',
                        'relations' => [
                            'Outlets' => 'outlets',
                            'Categories' => 'categories',
                            'Items' => 'items',
                            'Sale items' => 'saleItems',
                        ],
                    ],
                ]))
                ->successNotificationTitle('Discount deleted')
                ->requiresConfirmation()
                ->modalHeading(fn ($record) => 'Delete '.$record->name.' discount')
                ->modalIcon('heroicon-o-trash')
                ->icon('heroicon-o-trash')
                ->label('Delete discount')
                ->modalDescription('Are you sure you\'d like to delete this discount? This cannot be undone.')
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
        return 'Discount updated';
    }
}
