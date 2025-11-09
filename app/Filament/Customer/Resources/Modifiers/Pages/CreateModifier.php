<?php

namespace App\Filament\Customer\Resources\Modifiers\Pages;

use App\Filament\Customer\Resources\Modifiers\ModifierResource;
use App\Models\Item;
use Filament\Resources\Pages\CreateRecord;

class CreateModifier extends CreateRecord
{
    protected static string $resource = ModifierResource::class;


    protected function getHeaderActions(): array
    {
        return [
            $this->getCancelFormAction(),
            ...(static::canCreateAnother() ? [$this->getCreateAnotherFormAction()] : []),
            $this->getCreateFormAction()
                ->formId('form'),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }


    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Modifier created';
    }

    protected function afterCreate(): void
    {
        $data = $this->form->getRawState();

        // Check if the checkbox is checked and categories are selected
        if (isset($data['apply_to_category_items']) && $data['apply_to_category_items'] && isset($data['categories']) && !empty($data['categories'])) {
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
