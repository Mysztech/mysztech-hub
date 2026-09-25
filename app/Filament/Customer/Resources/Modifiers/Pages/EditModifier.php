<?php

namespace App\Filament\Customer\Resources\Modifiers\Pages;

use App\Filament\Customer\Resources\Modifiers\ModifierResource;
use App\Models\Item;
use App\Support\DeletionImpact;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditModifier extends EditRecord
{
    protected static string $resource = ModifierResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->modalContent(fn ($record) => DeletionImpact::view($record, [
                    'g0' => [
                        'label' => 'Modifier data',
                        'relations' => [
                            'Options' => 'modifierOptions',
                            'Sale modifiers' => 'saleModifiers',
                            'Sale modifier options' => 'saleModifierOptions',
                        ],
                    ],
                    'g1' => [
                        'label' => 'Links to this modifier',
                        'note' => 'Only the link is removed. The items, outlets, etc. themselves are kept.',
                        'relations' => [
                            'Items' => 'items',
                            'Outlets' => 'outlets',
                            'Categories' => 'categories',
                        ],
                    ],
                ]))
                ->successNotificationTitle('Modifier deleted')
                ->requiresConfirmation()
                ->modalHeading(fn ($record) => 'Delete '.$record->name.' modifier')
                ->modalIcon('heroicon-o-trash')
                ->icon('heroicon-o-trash')
                ->label('Delete modifier')
                ->modalDescription('Are you sure you\'d like to delete this modifier? This cannot be undone.')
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
        return 'Modifier updated';
    }

    protected function afterSave(): void
    {
        $data = $this->form->getRawState();

        // Check if the checkbox is checked and categories are selected
        if (isset($data['apply_to_category_items']) && $data['apply_to_category_items'] && isset($data['categories']) && ! empty($data['categories'])) {
            $this->applyModifierToCategoryItems($data['categories']);
        }
    }

    private function applyModifierToCategoryItems(array $categoryIds): void
    {
        // Get all items from the selected categories
        $items = Item::whereIn('category_id', $categoryIds)->get();

        // Attach the modifier to each item
        foreach ($items as $item) {
            $item->modifiers()->syncWithoutDetaching([$this->record->id]);
        }
    }
}
