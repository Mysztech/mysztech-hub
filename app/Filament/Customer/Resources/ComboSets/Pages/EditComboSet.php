<?php

namespace App\Filament\Customer\Resources\ComboSets\Pages;

use App\Filament\Customer\Resources\ComboSets\ComboSetResource;
use App\Models\ItemPackagingSet;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditComboSet extends EditRecord
{
    protected static string $resource = ComboSetResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        ComboSetResource::validateSet($data, $this->record);

        return $data;
    }

    protected function afterSave(): void
    {
        $this->record->item->forceFill(['packaging_enabled' => true])->save();
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->after(function (ItemPackagingSet $record): void {
                    $record->item->forceFill([
                        'packaging_enabled' => $record->item->packagingSets()->exists(),
                    ])->save();
                }),
            $this->getCancelFormAction(),
            $this->getSaveFormAction()->formId('form'),
        ];
    }
}
