<?php

namespace App\Filament\Customer\Resources\Categories\Pages;

use App\Filament\Customer\Resources\Categories\CategoryResource;
use App\Support\DeletionImpact;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditCategory extends EditRecord
{
    protected static string $resource = CategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->modalContent(fn ($record) => DeletionImpact::view($record, [
                    'g0' => [
                        'label' => 'Category data',
                        'relations' => [
                            'Sub-categories' => 'categories',
                            'Items' => 'items',
                            'Sale items' => 'saleItems',
                            'Page items' => 'pageItems',
                            'Receipt items' => 'receiptItems',
                        ],
                    ],
                    'g1' => [
                        'label' => 'Links to this category',
                        'note' => 'Only the link is removed. The discounts, modifiers, etc. themselves are kept.',
                        'relations' => [
                            'Discounts' => 'discounts',
                            'Modifiers' => 'modifiers',
                            'Taxes' => 'taxes',
                        ],
                    ],
                ]))
                ->before(function ($action, $record) {
                    if ($record->items()->exists()) {
                        Notification::make()
                            ->title('Cannot Delete Category')
                            ->body('This category still has items assigned. Please remove or reassign them first.')
                            ->danger()
                            ->send();

                        $action->halt();
                    }
                })
                ->successNotificationTitle('Category deleted')
                ->requiresConfirmation()
                ->modalHeading(fn ($record) => 'Delete '.$record->name.' category')
                ->modalIcon('heroicon-o-trash')
                ->icon('heroicon-o-trash')
                ->label('Delete category')
                ->modalDescription('Are you sure you\'d like to delete this category? This cannot be undone.')
                ->modalSubmitActionLabel('Yes, delete it'),
        ];
    }
}
