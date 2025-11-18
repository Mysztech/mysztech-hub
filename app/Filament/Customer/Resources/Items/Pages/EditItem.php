<?php

namespace App\Filament\Customer\Resources\Items\Pages;

use App\Filament\Customer\Resources\Items\ItemResource;
use App\Models\Inventory;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Storage;

class EditItem extends EditRecord
{
    protected static string $resource = ItemResource::class;

    public ?array $originalVariantOptionJson = [];

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->successNotificationTitle('Item deleted')
                ->requiresConfirmation()
                ->modalHeading(fn($record) => 'Delete ' . $record->name . ' item')
                ->modalIcon('heroicon-o-trash')
                ->icon('heroicon-o-trash')
                ->label('Delete item')
                ->modalDescription('Are you sure you\'d like to delete this item? This cannot be undone.')
                ->modalSubmitActionLabel('Yes, delete it')
                ->using(function ($record) {
                    if ($record->tracking_enabled) {
                        Notification::make()
                            ->danger()
                            ->title('Cannot Delete Item')
                            ->body('This item has tracking enabled. Please disable tracking first before deleting.')
                            ->send();

                        return false; // 100% cancels delete in all environments
                    }
                    return $record->delete();
                }),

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
        return 'Item updated';
    }


    // protected function afterFill(): void
    // {
    //     dd($this->data);
    // }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        if ($data['variant_option_json'] != null) {
            $data['enable_options'] = true;
        }

        return $data;
    }

    protected function beforeSave(): void
    {
        $this->originalVariantOptionJson = $this->record->variant_option_json;
    }

    protected function afterSave(): void
    {
        $item = $this->record;
        $currentTrackingState = $item->tracking_enabled;
        if ($currentTrackingState) {
            // Use the resource helper to manage inventory based on tracking state
            $item->enableTracking($this->originalVariantOptionJson);
        } else {
            $inventoryIds =  array_column($item->variant_option_json ?? [], 'inventory_id');
            $inventoryIds[] = $item->inventory_id ?? null;
            Inventory::whereIn('id', $inventoryIds)
                ->update(['is_enabled' => false]);
        }
    }
}
