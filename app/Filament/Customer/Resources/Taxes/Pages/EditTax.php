<?php

namespace App\Filament\Customer\Resources\Taxes\Pages;

use App\Filament\Customer\Resources\Taxes\TaxResource;
use App\Support\DeletionImpact;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTax extends EditRecord
{
    protected static string $resource = TaxResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->modalContent(fn ($record) => DeletionImpact::view($record, [
                    'g0' => [
                        'label' => 'Links to this tax',
                        'note' => 'Only the link is removed. The outlets, items, etc. themselves are kept.',
                        'relations' => [
                            'Outlets' => 'outlets',
                            'Categories' => 'categories',
                            'Items' => 'items',
                            'Sale items' => 'saleItems',
                            'Order options' => 'orderOptions',
                        ],
                    ],
                ]))
                ->successNotificationTitle('Tax deleted')
                ->requiresConfirmation()
                ->modalHeading(fn ($record) => 'Delete '.$record->name.' tax')
                ->modalIcon('heroicon-o-trash')
                ->icon('heroicon-o-trash')
                ->label('Delete tax')
                ->modalDescription('Are you sure you\'d like to delete this tax? This cannot be undone.')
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
        return 'Tax updated';
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $isOrderOptionChecked = $data['is_order_option_checked'];

        if (! $isOrderOptionChecked) {
            $this->record->orderOptions()->detach();
        }

        // dd($data);
        return $data;
    }
}
