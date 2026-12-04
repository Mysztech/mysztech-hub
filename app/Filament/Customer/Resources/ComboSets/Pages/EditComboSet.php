<?php

namespace App\Filament\Customer\Resources\ComboSets\Pages;

use App\Filament\Customer\Resources\ComboSets\ComboSetResource;
use App\Models\ItemPackagingSet;
use App\Services\ItemPackagingService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;

class EditComboSet extends EditRecord
{
    protected static string $resource = ComboSetResource::class;

    protected array $packagingSets = [];

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['packaging_sets'] = $this->record->packagingSets()
            ->with('choices')
            ->get()
            ->map(fn (ItemPackagingSet $set): array => [
                'id' => $set->id,
                'name' => $set->name,
                'selection_count' => $set->selection_count,
                'choice_ids' => $set->choices->mapWithKeys(
                    fn ($choice): array => [$choice->unit_item_id => $choice->id],
                )->all(),
                'selected_item_ids' => $set->choices->pluck('unit_item_id')->all(),
            ])
            ->all();

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->packagingSets = ComboSetResource::packagingSetsFromForm($data['packaging_sets'] ?? []);
        unset($data['packaging_sets']);

        return $data;
    }

    protected function afterSave(): void
    {
        try {
            app(ItemPackagingService::class)->sync($this->record, true, $this->packagingSets);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(collect($exception->errors())
                ->mapWithKeys(fn ($messages, $field) => ["data.{$field}" => $messages])
                ->all());
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            $this->getCancelFormAction(),
            $this->getSaveFormAction()->formId('form'),
        ];
    }
}
