<?php

namespace App\Filament\Customer\Resources\Variants\Pages;

use App\Filament\Customer\Resources\Variants\VariantResource;
use App\Support\DeletionImpact;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditVariant extends EditRecord
{
    protected static string $resource = VariantResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->modalContent(fn ($record) => DeletionImpact::view($record, [
                    'g0' => [
                        'label' => 'Variant data',
                        'relations' => [
                            'Options' => 'variantOptions',
                            'Sale variants' => 'saleVariants',
                        ],
                    ],
                    'g1' => [
                        'label' => 'Links to this variant',
                        'note' => 'Only the link is removed. The outlets themselves are kept.',
                        'relations' => [
                            'Outlets' => 'outlets',
                        ],
                    ],
                ]))
                ->successNotificationTitle('Variant deleted')
                ->requiresConfirmation()
                ->modalHeading(fn ($record) => 'Delete '.$record->name.' variant')
                ->modalIcon('heroicon-o-trash')
                ->icon('heroicon-o-trash')
                ->label('Delete variant')
                ->modalDescription('Are you sure you\'d like to delete this variant? This cannot be undone.')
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
        return 'Variant updated';
    }
}
