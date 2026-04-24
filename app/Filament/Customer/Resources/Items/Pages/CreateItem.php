<?php

namespace App\Filament\Customer\Resources\Items\Pages;

use App\Filament\Customer\Resources\Items\ItemResource;
use App\Models\Inventory;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CreateItem extends CreateRecord
{
    protected static string $resource = ItemResource::class;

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
        return 'Item created';
    }

    protected function afterCreate(): void
    {
        $trackingEnabled = $this->record->tracking_enabled ?? false;

        // Only create inventory if tracking is enabled
        if (!$trackingEnabled) {
            return;
        }

        $item = $this->record;
        $staff = Auth::user()?->staff;

        if (!$staff?->company_id) {
            return;
        }

        // Get selected outlets
        $outletIds = $item->outlets()->pluck('outlets.id')->toArray();

        if (empty($outletIds)) {
            return;
        }

        // Check if item has variants
        $hasVariants = !empty($item->variant_option_json);

        DB::transaction(function () use ($item, $outletIds, $hasVariants, $staff) {

            if ($hasVariants) {
                $newVariantOptionJson = [];

                foreach ($item->variant_option_json as $variant) {
                    $inventory = Inventory::createFromItem($item, $outletIds, $variant, $staff);
                    $variant['inventory_id'] = $inventory->id;
                    $newVariantOptionJson[] = $variant;
                }

                $item->variant_option_json = $newVariantOptionJson;
                $item->save();
            } else {
                $inventory = Inventory::createFromItem($item, $outletIds, null, $staff);
                $this->record->inventory_id = $inventory->id;
                $this->record->save();
            }
        });
    }
}
