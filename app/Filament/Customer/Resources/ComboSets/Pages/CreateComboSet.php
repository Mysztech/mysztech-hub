<?php

namespace App\Filament\Customer\Resources\ComboSets\Pages;

use App\Filament\Customer\Resources\ComboSets\ComboSetResource;
use App\Models\Item;
use App\Services\ItemPackagingService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreateComboSet extends CreateRecord
{
    protected static string $resource = ComboSetResource::class;

    protected array $packagingSets = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->packagingSets = ComboSetResource::packagingSetsFromForm($data['packaging_sets'] ?? []);
        unset($data['packaging_sets']);

        return $data;
    }

    protected function afterCreate(): void
    {
        try {
            app(ItemPackagingService::class)->sync($this->record, true, $this->packagingSets);
        } catch (ValidationException $exception) {
            $this->record = null;
            $this->form->model(Item::class);

            throw ValidationException::withMessages(collect($exception->errors())
                ->mapWithKeys(fn ($messages, $field) => ["data.{$field}" => $messages])
                ->all());
        }
    }
}
