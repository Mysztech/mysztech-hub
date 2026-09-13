<?php

namespace App\Services\OnlineOrdering;

use App\Models\Item;
use App\Models\OnlineOrderingSetting;
use App\Models\Outlet;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OnlineCatalogService
{
    public function settingForSlug(string $slug, bool $requireAcceptingOrders = false): OnlineOrderingSetting
    {
        $setting = OnlineOrderingSetting::query()
            ->with('outlet')
            ->where('slug', $slug)
            ->first();

        if (! $setting || ! $setting->is_enabled || ($requireAcceptingOrders && ! $setting->accepting_orders)) {
            abort(404);
        }

        return $setting;
    }

    public function menu(OnlineOrderingSetting $setting): array
    {
        $query = $setting->outlet->items()
            ->with(['category', 'itemRepresentation', 'modifiers.modifierOptions', 'taxes']);

        if (!empty($setting->categories) || !empty($setting->items)) {
            $query->where(function ($q) use ($setting) {
                if (!empty($setting->categories)) {
                    $q->orWhereIn('category_id', $setting->categories);
                }
                if (!empty($setting->items)) {
                    $q->orWhereIn('items.id', $setting->items);
                }
            });
        }

        return $query->orderBy('name')
            ->get()
            ->filter(fn (Item $item) => $this->isAvailable($item, $setting->outlet))
            ->map(fn (Item $item) => $this->menuItem($item))
            ->values()
            ->all();
    }

    /** @return array{items: array, subtotal: float, tax_amount: float, total_amount: float} */
    public function quote(OnlineOrderingSetting $setting, array $lines, string $fulfillmentType = 'pickup'): array
    {
        if (! $setting->accepts($fulfillmentType)) {
            throw ValidationException::withMessages(['fulfillment_type' => 'This fulfillment option is not available for the outlet.']);
        }

        $outlet = $setting->outlet;
        $items = [];
        $subtotal = 0.0;
        $taxAmount = 0.0;

        foreach ($lines as $line) {
            $item = $outlet->items()
                ->with(['category', 'modifiers.modifierOptions', 'taxes'])
                ->find($line['item_id']);

            if (! $item || ! $this->isAvailable($item, $outlet)) {
                throw ValidationException::withMessages(['items' => 'An item is no longer available at this outlet.']);
            }

            $quantity = round((float) $line['quantity'], 3);
            if ($quantity <= 0) {
                throw ValidationException::withMessages(['items' => 'Item quantity must be greater than zero.']);
            }

            $variant = $this->selectedVariant($item, $line['variant_id'] ?? null);
            $this->assertStock($item, $outlet, $variant, $quantity);
            $unitPrice = (float) ($variant['price'] ?? $item->price ?? 0);
            $selectedOptions = $this->selectedModifierOptions($item, $line['modifier_option_ids'] ?? []);
            $modifierUnitTotal = collect($selectedOptions)->sum('price');
            $lineSubtotal = round(($unitPrice + $modifierUnitTotal) * $quantity, 3);
            [$lineTax, $taxSnapshot, $addedTax] = $this->taxesFor($item, $lineSubtotal);
            $lineTotal = round($lineSubtotal + $addedTax, 3);

            $items[] = [
                'item_id' => $item->id,
                'inventory_id' => $variant['inventory_id'] ?? $item->inventory_id,
                'category_id' => $item->category_id,
                'item_name' => $item->name,
                'sku' => $variant['sku'] ?? $item->sku,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'modifier_total' => $modifierUnitTotal,
                'tax_amount' => $lineTax,
                'line_total' => $lineTotal,
                'variant_snapshot' => $variant,
                'modifier_snapshot' => $selectedOptions,
                'tax_snapshot' => $taxSnapshot,
                'remarks' => Arr::get($line, 'remarks'),
            ];
            $subtotal += $lineSubtotal;
            $taxAmount += $lineTax;
        }

        $total = round($subtotal + $this->addedTaxTotal($items), 3);

        if ($total < (float) $setting->minimum_order_amount) {
            throw ValidationException::withMessages([
                'items' => 'The minimum online order amount is '.number_format((float) $setting->minimum_order_amount, 2).'.',
            ]);
        }

        return [
            'items' => $items,
            'subtotal' => round($subtotal, 3),
            'tax_amount' => round($taxAmount, 3),
            'total_amount' => $total,
        ];
    }

    private function menuItem(Item $item): array
    {
        return [
            'id' => $item->id,
            'name' => $item->name,
            'description' => $item->description,
            'category' => $item->category ? ['id' => $item->category->id, 'name' => $item->category->name] : null,
            'price' => (float) $item->price,
            'image_url' => $item->itemRepresentation?->download_url,
            'variants' => $item->variants_enabled ? ($item->variant_option_json ?? []) : [],
            'modifiers' => $item->modifiers->map(fn ($modifier) => [
                'id' => $modifier->id,
                'name' => $modifier->name,
                'required_num' => (int) ($modifier->pivot->required_num ?? 0),
                'options' => $modifier->modifierOptions->map(fn ($option) => [
                    'id' => $option->id, 'name' => $option->name, 'price' => (float) $option->price,
                ])->values(),
            ])->values(),
        ];
    }

    private function isAvailable(Item $item, Outlet $outlet): bool
    {
        if (! $item->tracking_enabled) {
            return true;
        }

        $inventoryIds = $item->variants_enabled
            ? collect($item->variant_option_json ?? [])->pluck('inventory_id')->filter()
            : collect([$item->inventory_id])->filter();

        return $inventoryIds->isNotEmpty() && DB::table('inventory_outlet')
            ->where('outlet_id', $outlet->id)
            ->whereIn('inventory_id', $inventoryIds)
            ->where('is_enabled', true)
            ->where('current_quantity', '>', 0)
            ->exists();
    }

    private function selectedVariant(Item $item, ?string $variantId): ?array
    {
        if (! $item->variants_enabled) {
            return null;
        }

        $variant = collect($item->variant_option_json ?? [])->firstWhere('id', $variantId);
        if (! $variant) {
            throw ValidationException::withMessages(['items' => 'A valid variant is required for this item.']);
        }

        return $variant;
    }

    private function selectedModifierOptions(Item $item, array $optionIds): array
    {
        $optionIds = array_values(array_unique($optionIds));
        $selected = [];

        foreach ($item->modifiers as $modifier) {
            $options = $modifier->modifierOptions->whereIn('id', $optionIds)->values();
            $required = (int) ($modifier->pivot->required_num ?? 0);
            if ($options->count() < $required) {
                throw ValidationException::withMessages(['items' => "{$modifier->name} requires {$required} selection(s)."]);
            }
            foreach ($options as $option) {
                $selected[] = ['modifier_id' => $modifier->id, 'modifier_name' => $modifier->name, 'id' => $option->id, 'name' => $option->name, 'price' => (float) $option->price];
            }
        }

        if (count($selected) !== count($optionIds)) {
            throw ValidationException::withMessages(['items' => 'An invalid modifier option was selected.']);
        }

        return $selected;
    }

    private function assertStock(Item $item, Outlet $outlet, ?array $variant, float $quantity): void
    {
        if (! $item->tracking_enabled) {
            return;
        }

        $inventoryId = $variant['inventory_id'] ?? $item->inventory_id;
        $hasEnoughStock = $inventoryId && DB::table('inventory_outlet')
            ->where('outlet_id', $outlet->id)
            ->where('inventory_id', $inventoryId)
            ->where('is_enabled', true)
            ->where('current_quantity', '>=', $quantity)
            ->exists();

        if (! $hasEnoughStock) {
            throw ValidationException::withMessages(['items' => "{$item->name} no longer has enough stock available."]);
        }
    }

    /** @return array{0: float, 1: array, 2: float} */
    private function taxesFor(Item $item, float $lineSubtotal): array
    {
        $totalTax = 0.0;
        $addedTax = 0.0;
        $snapshot = [];
        foreach ($item->taxes as $tax) {
            $rate = (float) $tax->rate;
            $isIncluded = (string) $tax->type === '2';
            $amount = $isIncluded
                ? round($lineSubtotal - ($lineSubtotal / (1 + ($rate / 100))), 3)
                : round($lineSubtotal * ($rate / 100), 3);
            $totalTax += $amount;
            if (! $isIncluded) {
                $addedTax += $amount;
            }
            $snapshot[] = ['id' => $tax->id, 'name' => $tax->name, 'rate' => $rate, 'type' => $tax->type, 'amount' => $amount];
        }

        return [round($totalTax, 3), $snapshot, round($addedTax, 3)];
    }

    private function addedTaxTotal(array $items): float
    {
        return round(collect($items)->sum(fn ($item) => collect($item['tax_snapshot'])->where('type', '!=', '2')->sum('amount')), 3);
    }
}
