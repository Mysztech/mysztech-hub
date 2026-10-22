<?php

namespace App\Services;

use App\Models\Item;
use App\Models\ItemOutletPrice;
use Illuminate\Validation\ValidationException;

class ItemOutletPriceService
{
    /**
     * Resolve the price a POS should use for the given outlet. Strict outlet
     * pricing intentionally has no global fallback.
     */
    public function resolve(Item $item, string $outletId, ?string $variantKey = null): mixed
    {
        $key = $item->variants_enabled ? (string) $variantKey : '';
        $override = $item->outletPrices()
            ->where('outlet_id', $outletId)
            ->where('variant_key', $key)
            ->value('selling_price');

        if ($override !== null) {
            return $override;
        }

        if ($item->outlet_pricing_enabled) {
            return null;
        }

        if (! $item->variants_enabled) {
            return $item->price;
        }

        return collect($item->variant_option_json ?? [])
            ->firstWhere('id', $key)['price'] ?? null;
    }

    /**
     * Replace an item's outlet overrides with the submitted form state.
     */
    public function sync(Item $item, array $overrides): void
    {
        $outletIds = $item->outlets()->pluck('outlets.id')->all();
        $variantKeys = $item->variants_enabled
            ? collect($item->variant_option_json ?? [])->pluck('id')->filter()->map(fn ($id) => (string) $id)->all()
            : [''];

        $this->validateStrict(
            (bool) $item->outlet_pricing_enabled,
            $outletIds,
            $variantKeys,
            $overrides,
        );

        if (! $item->outlet_pricing_enabled) {
            $item->outletPrices()->withTrashed()->get()
                ->filter(fn (ItemOutletPrice $price) => ! in_array($price->outlet_id, $outletIds, true)
                    || ! in_array($price->variant_key, $variantKeys, true))
                ->each->delete();

            return;
        }

        $submitted = collect($overrides)
            ->filter(fn (array $override) => filled($override['outlet_id'] ?? null) && filled($override['selling_price'] ?? null))
            ->filter(function (array $override) use ($outletIds, $variantKeys) {
                $outletId = (string) $override['outlet_id'];
                $variantKey = (string) ($override['variant_key'] ?? '');

                // Outlet and variant removals leave stale form state behind;
                // dropping it here removes the old override below.
                return in_array($outletId, $outletIds, true)
                    && in_array($variantKey, $variantKeys, true);
            })
            ->map(fn (array $override) => [
                'outlet_id' => (string) $override['outlet_id'],
                'variant_key' => (string) ($override['variant_key'] ?? ''),
                'selling_price' => $override['selling_price'],
            ])
            ->unique(fn (array $override) => $override['outlet_id'].'|'.$override['variant_key'])
            ->values();

        $existing = $item->outletPrices()->withTrashed()->get()->keyBy(
            fn (ItemOutletPrice $price) => $price->outlet_id.'|'.$price->variant_key
        );

        foreach ($submitted as $override) {
            $key = $override['outlet_id'].'|'.$override['variant_key'];
            $price = $existing->pull($key);

            if ($price) {
                if ($price->trashed()) {
                    $price->restore();
                }
                $price->update(['selling_price' => $override['selling_price']]);
            } else {
                $item->outletPrices()->create($override);
            }
        }

        $existing->each->delete();
    }

    /**
     * Validate the form state before its Item and outlet relationships are
     * persisted, so strict pricing cannot leave a partially saved item.
     *
     * @param array<int, string> $outletIds
     * @param array<int, string> $variantKeys
     * @param array<int, array<string, mixed>> $overrides
     */
    public function validateStrict(bool $enabled, array $outletIds, array $variantKeys, array $overrides): void
    {
        if (! $enabled) {
            return;
        }

        if (empty($outletIds)) {
            throw ValidationException::withMessages([
                'outlet_options' => 'Select at least one outlet before enabling outlet-specific pricing.',
            ]);
        }

        $valid = collect($overrides)
            ->filter(fn (array $override) => filled($override['outlet_id'] ?? null) && filled($override['selling_price'] ?? null))
            ->filter(fn (array $override) => in_array((string) $override['outlet_id'], $outletIds, true)
                && in_array((string) ($override['variant_key'] ?? ''), $variantKeys, true));

        $submittedKeys = $valid
            ->map(fn (array $override) => (string) $override['outlet_id'].'|'.(string) ($override['variant_key'] ?? ''));

        $requiredKeys = collect($outletIds)
            ->flatMap(fn (string $outletId) => collect($variantKeys)
                ->map(fn (string $variantKey) => $outletId.'|'.$variantKey));

        if ($submittedKeys->count() !== $submittedKeys->unique()->count() || $requiredKeys->diff($submittedKeys)->isNotEmpty()) {
            throw ValidationException::withMessages([
                'outlet_price_overrides' => 'Set one price for every selected outlet and every current variant.',
            ]);
        }
    }
}
