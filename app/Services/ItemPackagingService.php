<?php

namespace App\Services;

use App\Models\Item;
use App\Models\ItemPackagingSet;
use App\Models\ItemPackagingSetItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ItemPackagingService
{
    public function sync(Item $item, bool $enabled, array $sets): void
    {
        if ($enabled) {
            $this->validate($item, $sets);
        } else {
            $this->validateItemCanBeChosen($item);
        }

        DB::transaction(function () use ($item, $enabled, $sets): void {
            $item->forceFill(['packaging_enabled' => $enabled])->save();

            if ($enabled) {
                $this->syncSets($item, $sets);
            }
        });
    }

    public function validateOutletCoverage(Item $item): void
    {
        $this->validateItemCanBeChosen($item);
    }

    public function validate(Item $item, array $sets): void
    {
        $this->validateItemCanBeChosen($item);
        $this->validateSets($item, $sets);
    }

    public function validateStored(Item $item): void
    {
        if (! $item->packaging_enabled) {
            $this->validateItemCanBeChosen($item);

            return;
        }

        $sets = $item->packagingSets()
            ->with('choices')
            ->get()
            ->map(fn (ItemPackagingSet $set): array => [
                'id' => $set->id,
                'name' => $set->name,
                'selection_count' => $set->selection_count,
                'choices' => $set->choices->map(fn (ItemPackagingSetItem $choice): array => [
                    'id' => $choice->id,
                    'unit_item_id' => $choice->unit_item_id,
                ])->all(),
            ])
            ->all();

        $this->validate($item, $sets);
    }

    private function validateItemCanBeChosen(Item $item): void
    {
        $itemOutletIds = $item->outlets()->pluck('outlets.id')->all();

        $item->selectedInPackagingSets()
            ->whereHas('item', fn ($query) => $query->where('packaging_enabled', true))
            ->get()
            ->each(function (ItemPackagingSet $set) use ($item, $itemOutletIds): void {
                if ($item->variants_enabled) {
                    $this->fail("{$item->name} is used in {$set->item->name} and cannot use variants.");
                }

                if ($item->packaging_enabled) {
                    $this->fail("{$item->name} is used in {$set->item->name} and cannot be another combo.");
                }

                $missing = $set->item->outlets()->pluck('outlets.id')->diff($itemOutletIds);

                if ($missing->isNotEmpty()) {
                    throw ValidationException::withMessages([
                        'outlet_options' => "{$item->name} must remain available in every outlet used by {$set->item->name}.",
                    ]);
                }
            });
    }

    private function validateSets(Item $item, array $sets): void
    {
        if ($item->variants_enabled) {
            $this->fail('Combo items cannot use variants.');
        }

        if ($item->selectedInPackagingSets()
            ->whereHas('item', fn ($query) => $query->where('packaging_enabled', true))
            ->exists()) {
            $this->fail('An item offered in an active combo cannot also be a combo.');
        }

        $sets = collect($sets)->filter(fn (array $set): bool => filled($set['name'] ?? null));

        if ($sets->isEmpty()) {
            $this->fail('Add at least one combo set.');
        }

        $comboOutletIds = $item->outlets()->pluck('outlets.id');

        foreach ($sets as $set) {
            $selectionCount = $set['selection_count'] ?? null;
            $choices = collect($set['choices'] ?? [])->filter(fn (array $choice): bool => filled($choice['unit_item_id'] ?? null));

            if (! filter_var($selectionCount, FILTER_VALIDATE_INT) || (int) $selectionCount < 1) {
                $this->fail("{$set['name']} must require at least one selection.");
            }

            if ($choices->count() < (int) $selectionCount) {
                $this->fail("{$set['name']} needs at least {$selectionCount} registered item choices.");
            }

            if ($choices->pluck('unit_item_id')->duplicates()->isNotEmpty()) {
                $this->fail("{$set['name']} cannot contain the same item twice.");
            }

            $units = Item::query()->whereKey($choices->pluck('unit_item_id'))->get()->keyBy('id');

            if ($units->count() !== $choices->count()) {
                $this->fail("{$set['name']} contains an unavailable registered item.");
            }

            foreach ($units as $unit) {
                if ($unit->is($item)) {
                    $this->fail('A combo cannot contain itself.');
                }

                if ($unit->variants_enabled || $unit->packaging_enabled) {
                    $this->fail("{$unit->name} cannot be offered as a combo choice.");
                }

                if ($comboOutletIds->diff($unit->outlets()->pluck('outlets.id'))->isNotEmpty()) {
                    $this->fail("{$unit->name} must be available in every outlet used by this combo.");
                }
            }
        }
    }

    private function syncSets(Item $item, array $sets): void
    {
        $setIds = [];

        foreach (collect($sets)->filter(fn (array $set): bool => filled($set['name'] ?? null))->values() as $position => $state) {
            $set = filled($state['id'] ?? null)
                ? $item->packagingSets()->find($state['id'])
                : null;
            $set ??= new ItemPackagingSet(['item_id' => $item->id]);
            $set->id ??= (string) Str::ulid();
            $set->fill([
                'name' => $state['name'],
                'selection_count' => $state['selection_count'],
                'order_column' => $position,
            ])->save();
            $setIds[] = $set->id;

            $choiceIds = [];
            foreach (collect($state['choices'] ?? [])->filter(fn (array $choice): bool => filled($choice['unit_item_id'] ?? null)) as $choiceState) {
                $choice = filled($choiceState['id'] ?? null)
                    ? $set->choices()->find($choiceState['id'])
                    : null;
                $choice ??= new ItemPackagingSetItem(['item_packaging_set_id' => $set->id]);
                $choice->id ??= (string) Str::ulid();
                $choice->unit_item_id = $choiceState['unit_item_id'];
                $choice->save();
                $choiceIds[] = $choice->id;
            }

            $set->choices()->whereNotIn('id', $choiceIds)->get()->each->delete();
        }

        $item->packagingSets()->whereNotIn('id', $setIds)->get()->each(function (ItemPackagingSet $set): void {
            $set->choices()->get()->each->delete();
            $set->delete();
        });
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['packaging_sets' => $message]);
    }
}
