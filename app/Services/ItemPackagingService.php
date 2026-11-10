<?php

namespace App\Services;

use App\Enums\ItemSoldByEnum;
use App\Models\Item;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ItemPackagingService
{
    public function sync(Item $item, bool $enabled, array $units): void
    {
        $this->validateOutletCoverage($item);
        $syncData = [];

        if ($enabled) {
            $syncData = $this->validatedSyncData($item, $units);
        }

        DB::transaction(function () use ($item, $enabled, $syncData): void {
            $item->forceFill(['packaging_enabled' => $enabled])->save();

            if ($enabled) {
                $item->packagingUnits()->sync($syncData);
            }
        });
    }

    public function validateOutletCoverage(Item $item): void
    {
        $unitOutletIds = $item->outlets()->pluck('outlets.id')->all();

        $item->usedInPackaging()
            ->where('packaging_enabled', true)
            ->get()
            ->each(function (Item $packaging) use ($item, $unitOutletIds): void {
                if ($item->variants_enabled) {
                    $this->fail("{$item->name} is used in {$packaging->name} and cannot use variants.");
                }

                $missing = $packaging->outlets()->pluck('outlets.id')->diff($unitOutletIds);

                if ($missing->isNotEmpty()) {
                    throw ValidationException::withMessages([
                        'outlet_options' => "{$item->name} must remain available in every outlet used by {$packaging->name}.",
                    ]);
                }
            });
    }

    private function validatedSyncData(Item $item, array $units): array
    {
        if ($item->variants_enabled) {
            $this->fail('Packaging items cannot use variants.');
        }

        if ($item->usedInPackaging()->where('packaging_enabled', true)->exists()) {
            $this->fail('An item used as a unit cannot also be packaging.');
        }

        $rows = collect($units)->filter(fn (array $row): bool => filled($row['unit_item_id'] ?? null));

        if ($rows->isEmpty()) {
            $this->fail('Add at least one registered unit.');
        }

        if ($rows->pluck('unit_item_id')->duplicates()->isNotEmpty()) {
            $this->fail('Each unit can only be added once.');
        }

        if ($rows->contains(fn (array $row): bool => ($row['unit_item_id'] ?? null) === $item->getKey())) {
            $this->fail('Packaging cannot contain itself.');
        }

        $unitItems = Item::query()
            ->whereKey($rows->pluck('unit_item_id'))
            ->get()
            ->keyBy('id');

        if ($unitItems->count() !== $rows->count()) {
            $this->fail('Every unit must be a registered item available to your account.');
        }

        $packagingOutletIds = $item->outlets()->pluck('outlets.id');
        $syncData = [];

        foreach ($rows as $row) {
            $unit = $unitItems->get($row['unit_item_id']);
            $quantity = $row['quantity'] ?? null;

            if ($unit->variants_enabled) {
                $this->fail("{$unit->name} uses variants and cannot be selected as a unit.");
            }

            if ($unit->packaging_enabled) {
                $this->fail("{$unit->name} is packaging and cannot be nested inside another package.");
            }

            if (! is_numeric($quantity) || (float) $quantity <= 0 || ! preg_match('/^\d+(?:\.\d{1,3})?$/', (string) $quantity)) {
                $this->fail("Enter a positive quantity with up to three decimal places for {$unit->name}.");
            }

            if ($unit->sold_by === ItemSoldByEnum::Item()->value && floor((float) $quantity) !== (float) $quantity) {
                $this->fail("{$unit->name} is sold by item, so its quantity must be a whole number.");
            }

            $missingOutlets = $packagingOutletIds->diff($unit->outlets()->pluck('outlets.id'));
            if ($missingOutlets->isNotEmpty()) {
                $this->fail("{$unit->name} must be available in every outlet used by this packaging.");
            }

            $syncData[$unit->id] = ['quantity' => $quantity];
        }

        return $syncData;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['packaging_units' => $message]);
    }
}
