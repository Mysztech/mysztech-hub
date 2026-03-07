<?php

namespace App\Filament\Customer\Resources\Items\Pages;

use App\Enums\TransactionTypeEnum;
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
        $companyId = $staff?->company_id;

        if (!$companyId) {
            return;
        }

        // Get selected outlets
        $outletIds = $item->outlets()->pluck('outlets.id')->toArray();

        if (empty($outletIds)) {
            return;
        }

        // Check if item has variants
        $hasVariants = !empty($item->variant_option_json);

        DB::transaction(function () use ($item, $outletIds, $companyId, $staff, $hasVariants) {

            if ($hasVariants) {

                $newVariantOptionJson = [];
                // Create inventory for each variant
                foreach ($item->variant_option_json as $variant) {

                    $inventory = Inventory::create([
                        'name' => $item->name . ' ' . $variant['name'],
                        'company_id' => $companyId,
                        'average_cost' => $variant['cost'] ?? 0,
                        'last_cost' => $variant['cost'] ?? 0,
                        'created_by_id' => $staff?->id,
                        'updated_by_id' => $staff?->id,
                        'selling_price' => $variant['price'] ?? 0,
                        'category_id' => $item->category_id,
                        'is_enabled' => true,
                    ]);

                    $inventory->outlets()->attach($outletIds);

                    // Update variant with inventory ID
                    $variant['inventory_id'] = $inventory->id;
                    $newVariantOptionJson[] = $variant;
                }
                // Update item's variant_option_json with inventory IDs
                $item->variant_option_json = $newVariantOptionJson;
                $item->save();
            } else {
                // Create inventory for item without variants
                $inventory = Inventory::create([
                    'name' => $item->name,
                    'company_id' => $companyId,
                    'average_cost' => $item->cost ?? 0,
                    'last_cost' => $item->cost ?? 0,
                    'created_by_id' => $staff?->id,
                    'updated_by_id' => $staff?->id,
                    'selling_price' => $item->price ?? 0,
                    'category_id' => $item->category_id,
                    'is_enabled' => true,
                ]);

                $inventory->outlets()->attach($outletIds);

                $this->record->inventory_id = $inventory->id;
                $this->record->save();
            }
        });
    }
}
