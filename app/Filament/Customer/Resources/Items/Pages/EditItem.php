<?php

namespace App\Filament\Customer\Resources\Items\Pages;

use App\Filament\Customer\Resources\Items\ItemResource;
use App\Models\Inventory;
use App\Models\ModifierOption;
use App\Services\ItemOutletPriceService;
use App\Support\DeletionImpact;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditItem extends EditRecord
{
    protected static string $resource = ItemResource::class;

    public ?array $originalVariantOptionJson = [];

    public ?string $originalInventoryId = null;

    public bool $originalVariantsEnabled = false;

    protected ?array $modifiersConfig = null;

    protected mixed $lowStockThreshold = null;

    protected array $outletPriceOverrides = [];

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->modalContent(fn ($record) => DeletionImpact::view($record, [
                    'g0' => [
                        'label' => 'Item data',
                        'relations' => [
                            'Sale items' => 'saleItems',
                            'Receipt items' => 'receiptItems',
                        ],
                    ],
                    'g1' => [
                        'label' => 'Links to this item',
                        'note' => 'Only the link is removed. The modifiers, taxes, etc. themselves are kept.',
                        'relations' => [
                            'Modifiers' => 'modifiers',
                            'Taxes' => 'taxes',
                            'Outlets' => 'outlets',
                            'Discounts' => 'discounts',
                        ],
                    ],
                ]))
                ->successNotificationTitle('Item deleted')
                ->requiresConfirmation()
                ->modalHeading(fn ($record) => 'Delete '.$record->name.' item')
                ->modalIcon('heroicon-o-trash')
                ->icon('heroicon-o-trash')
                ->label('Delete item')
                ->modalDescription('Are you sure you\'d like to delete this item? This cannot be undone. Please note that Items with *Tracking Enabled* cannot be deleted. Please disable tracking')
                ->modalSubmitActionLabel('Yes, delete it')
                ->using(function ($record, $action) {
                    if (ModifierOption::query()->where('item_id', $record->getKey())->exists()) {
                        Notification::make()
                            ->danger()
                            ->title('Cannot Delete Item')
                            ->body('This item is used in a combo set. Remove it from the modifier option first.')
                            ->send();

                        $action->cancel();

                        return false;
                    }

                    if ($record->tracking_enabled) {
                        Notification::make()
                            ->danger()
                            ->title('Cannot Delete Item')
                            ->body('This item has tracking enabled. Please disable tracking first before deleting.')
                            ->send();

                        $action->cancel(); // 100% cancels delete in all environments

                        return false;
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
        // low_stock_threshold is stored per inventory outlet, but edited as a single value
        $data['low_stock_threshold'] = $this->record->getLowStockThreshold();
        $existingOutletPriceOverrides = $this->record->outletPrices()
            ->orderBy('outlet_id')
            ->orderBy('variant_key')
            ->get(['outlet_id', 'variant_key', 'selling_price'])
            ->map(fn ($price) => [
                'outlet_id' => $price->outlet_id,
                'variant_key' => $price->variant_key,
                'selling_price' => $price->selling_price,
            ])
            ->all();

        $data['outlet_price_values'] = ItemResource::outletPriceValues($existingOutletPriceOverrides);

        // No other transformation needed - use variants_enabled directly
        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Extract modifiers_config before saving (it's not a database column)
        $this->modifiersConfig = $data['modifiers_config'] ?? [];
        unset($data['modifiers_config']);

        // low_stock_threshold lives on the inventory_outlet pivot, not on the item
        $this->lowStockThreshold = $data['low_stock_threshold'] ?? null;
        unset($data['low_stock_threshold']);

        $formState = $this->form->getRawState();
        $outletIds = $formState['outlet_options'] ?? $this->record->outlets()->pluck('outlets.id')->all();
        $data['outlet_price_values'] = ItemResource::fillMissingOutletPriceValues(
            $data['outlet_price_values'] ?? [],
            $outletIds,
            (bool) ($data['variants_enabled'] ?? false),
            $data['variant_option_json'] ?? [],
            $formState['price'] ?? $this->record->price,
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

    protected function beforeSave(): void
    {
        $this->originalVariantOptionJson = $this->record->variant_option_json;
        $this->originalInventoryId = $this->record->inventory_id;
        $this->originalVariantsEnabled = $this->record->variants_enabled;
    }

    protected function afterSave(): void
    {
        $item = $this->record;

        // Sync modifiers with required_num pivot data
        if ($this->modifiersConfig !== null) {
            $syncData = [];
            foreach ($this->modifiersConfig as $config) {
                if (! empty($config['modifier_id'])) {
                    $syncData[$config['modifier_id']] = [
                        'required_num' => $config['required_num'] ?? null,
                    ];
                }
            }
            $item->modifiers()->sync($syncData);
        }

        $currentTrackingState = $item->tracking_enabled;
        $wasVariantsEnabled = $this->originalVariantsEnabled;
        $nowVariantsEnabled = $item->variants_enabled;

        if ($currentTrackingState) {
            // Handle inventory when tracking is enabled
            $item->enableTracking($this->originalVariantOptionJson);

            // One threshold for the whole item, applied to every inventory outlet
            $item->applyLowStockThreshold($this->lowStockThreshold);

            // Clean up orphaned inventories when switching modes
            if ($nowVariantsEnabled && ! $wasVariantsEnabled) {
                // Switching FROM simple TO variants: disable old item-level inventory
                if ($this->originalInventoryId && $this->originalInventoryId !== $item->inventory_id) {
                    Inventory::where('id', $this->originalInventoryId)
                        ->update(['is_enabled' => false]);
                }
            } elseif (! $nowVariantsEnabled && $wasVariantsEnabled) {
                // Switching FROM variants TO simple: disable old variant inventories
                $oldVariantInventoryIds = array_filter(
                    array_column($this->originalVariantOptionJson ?? [], 'inventory_id')
                );
                if (! empty($oldVariantInventoryIds)) {
                    Inventory::whereIn('id', $oldVariantInventoryIds)
                        ->update(['is_enabled' => false]);
                }
            }
        } else {
            // Disable all inventories when tracking is disabled
            // Keep inventory_id references for re-enabling later
            $inventoryIds = array_column($item->variant_option_json ?? [], 'inventory_id');
            if ($item->inventory_id) {
                $inventoryIds[] = $item->inventory_id;
            }
            // Also include the original inventory_id in case it was changed
            if ($this->originalInventoryId && ! in_array($this->originalInventoryId, $inventoryIds)) {
                $inventoryIds[] = $this->originalInventoryId;
            }

            // Filter out null/empty values
            $inventoryIds = array_filter($inventoryIds);

            if (! empty($inventoryIds)) {
                Inventory::whereIn('id', $inventoryIds)
                    ->update(['is_enabled' => false]);
            }
        }

        app(ItemOutletPriceService::class)->sync($item, $this->outletPriceOverrides);
    }
}
