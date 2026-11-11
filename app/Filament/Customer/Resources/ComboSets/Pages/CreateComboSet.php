<?php

namespace App\Filament\Customer\Resources\ComboSets\Pages;

use App\Filament\Customer\Resources\ComboSets\ComboSetResource;
use App\Services\ItemPackagingService;
use Filament\Resources\Pages\CreateRecord;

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
        app(ItemPackagingService::class)->sync($this->record, true, $this->packagingSets);
    }
}
