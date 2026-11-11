<?php

namespace App\Filament\Customer\Resources\ComboSets\Pages;

use App\Filament\Customer\Resources\ComboSets\ComboSetResource;
use App\Models\ItemPackagingSet;
use Filament\Resources\Pages\CreateRecord;

class CreateComboSet extends CreateRecord
{
    protected static string $resource = ComboSetResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        ComboSetResource::validateSet($data);

        $data['order_column'] = ItemPackagingSet::query()
            ->where('item_id', $data['item_id'])
            ->max('order_column') + 1;

        return $data;
    }

    protected function afterCreate(): void
    {
        $this->record->item->forceFill(['packaging_enabled' => true])->save();
    }
}
