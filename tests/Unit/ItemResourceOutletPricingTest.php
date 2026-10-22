<?php

use App\Http\Resources\v1\ItemResource;
use App\Models\Item;
use Illuminate\Http\Request;

it('keeps an outlet-priced item API-compatible without persisting a base price', function () {
    $item = new Item([
        'id' => '01JOUTLETPRICE0000000000000',
        'name' => 'Coffee',
        'outlet_pricing_enabled' => true,
        'price' => null,
    ]);

    $payload = (new ItemResource($item))->toArray(new Request);

    expect($item->price)->toBeNull()
        ->and($payload['price'])->toBe(0)
        ->and($payload['outlet_pricing_enabled'])->toBeTrue();
});

it('keeps variant payload prices numeric while outlet pricing is enabled', function () {
    $item = new Item([
        'id' => '01JOUTLETPRICE0000000000001',
        'name' => 'Coffee',
        'variants_enabled' => true,
        'outlet_pricing_enabled' => true,
        'variant_option_json' => [
            ['id' => 'small', 'name' => 'Small', 'price' => null],
        ],
    ]);

    $payload = (new ItemResource($item))->toArray(new Request);
    $variants = json_decode($payload['variant_option_json'], true);

    expect($item->variant_option_json[0]['price'])->toBeNull()
        ->and($variants[0]['price'])->toBe(0);
});
