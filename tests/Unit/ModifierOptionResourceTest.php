<?php

use App\Http\Resources\v1\ModifierOptionResource;
use App\Models\Item;
use App\Models\ModifierOption;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;

it('adds an optional catalog item link without changing existing modifier option fields', function () {
    $option = new ModifierOption([
        'id' => '01KCOMBOOPTION000000000000',
        'modifier_id' => '01KCOMBOMODIFIER0000000000',
        'item_id' => '01KCOMBOITEM00000000000000',
        'name' => 'Fries',
        'price' => 0,
        'cost' => 2,
        'order_column' => 1,
    ]);

    $payload = (new ModifierOptionResource($option))->toArray(new Request);

    expect($payload['item_id'])->toBe('01KCOMBOITEM00000000000000')
        ->and($payload['name'])->toBe('Fries')
        ->and($payload['price'])->toBe(0)
        ->and($payload['cost'])->toBe(2);
});

it('keeps the catalog item link nullable for existing modifier options', function () {
    $option = new ModifierOption([
        'name' => 'Extra sauce',
        'price' => 1,
    ]);

    $payload = (new ModifierOptionResource($option))->toArray(new Request);

    expect($payload['item_id'])->toBeNull()
        ->and($option->item())->toBeInstanceOf(BelongsTo::class)
        ->and($option->item()->getRelated())->toBeInstanceOf(Item::class);
});
