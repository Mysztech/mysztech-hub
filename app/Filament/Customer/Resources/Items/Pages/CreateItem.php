<?php

namespace App\Filament\Customer\Resources\Items\Pages;

use App\Filament\Customer\Resources\Items\ItemResource;
use App\Models\Inventory;
use App\Services\ItemOutletPriceService;
use App\Services\ItemPackagingService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CreateItem extends CreateRecord
{
    protected static string $resource = ItemResource::class;

    protected ?array $modifiersConfig = null;

    protected bool $packagingEnabled = false;

    protected array $packagingUnits = [];

    protected mixed $lowStockThreshold = null;

    protected array $outletPriceOverrides = [];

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

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Extract modifiers_config before saving (it's not a database column)
        $this->modifiersConfig = $data['modifiers_config'] ?? [];
        unset($data['modifiers_config']);

        $this->packagingEnabled = (bool) ($data['packaging_enabled'] ?? false);
        $this->packagingUnits = $data['packaging_units'] ?? [];
        unset($data['packaging_enabled'], $data['packaging_units']);

        // low_stock_threshold lives on the inventory_outlet pivot, not on the item
        $this->lowStockThreshold = $data['low_stock_threshold'] ?? null;
        unset($data['low_stock_threshold']);

        $formState = $this->form->getRawState();
        $outletIds = $formState['outlet_options'] ?? [];
        $data['outlet_price_values'] = ItemResource::fillMissingOutletPriceValues(
            $data['outlet_price_values'] ?? [],
            $outletIds,
            (bool) ($data['variants_enabled'] ?? false),
            $data['variant_option_json'] ?? [],
            $formState['price'] ?? null,
        );

        $this->outletPriceOverrides = ItemResource::outletPriceOverrides(
            $data['outlet_price_values'],
            (bool) ($data['variants_enabled'] ?? false),
            $data['variant_option_json'] ?? [],
        );
        unset($data['outlet_price_values']);

        app(ItemOutletPriceService::class)->validateStrict(
            (bool) ($data['outlet_pricing_enabled'] ?? false),
            $outletIds,
            (bool) ($data['variants_enabled'] ?? false)
                ? collect($data['variant_option_json'] ?? [])->pluck('id')->filter()->map(fn ($id) => (string) $id)->all()
                : [''],
            $this->outletPriceOverrides,
        );

        return $data;
    }

    protected function afterCreate(): void
    {
        $item = $this->record;

        app(ItemPackagingService::class)->sync($item, $this->packagingEnabled, $this->packagingUnits);

        // Sync modifiers with required_num pivot data
        if (!empty($this->modifiersConfig)) {
            $syncData = [];
            foreach ($this->modifiersConfig as $config) {
                if (!empty($config['modifier_id'])) {
                    $syncData[$config['modifier_id']] = [
                        'required_num' => $config['required_num'] ?? null,
                    ];
                }
            }
            $item->modifiers()->sync($syncData);
        }

        $trackingEnabled = $item->tracking_enabled ?? false;

        $staff = Auth::user()?->staff;

        // Get selected outlets
        $outletIds = $item->outlets()->pluck('outlets.id')->toArray();

        // Inventory is optional, while outlet pricing applies to every item.
        if ($trackingEnabled && $staff?->company_id && ! empty($outletIds)) {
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
                    $item->inventory_id = $inventory->id;
                    $item->save();
                }

                // One threshold for the whole item, applied to every inventory outlet
                $item->applyLowStockThreshold($this->lowStockThreshold);
            });
        }

        app(ItemOutletPriceService::class)->sync($item, $this->outletPriceOverrides);
    }
}
