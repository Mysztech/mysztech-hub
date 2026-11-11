<?php

use App\Filament\Customer\Resources\ComboSets\ComboSetResource;
use App\Filament\Customer\Resources\Items\ItemResource as FilamentItemResource;
use App\Http\Resources\v1\ItemResource;
use App\Http\Resources\v1\SaleItemResource;
use App\Models\Item;
use App\Models\SaleItem;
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

it('converts keyed simple outlet prices into persistence rows', function () {
    $rows = FilamentItemResource::outletPriceOverrides([
        'outlet-a' => ['_base' => '12.50'],
        'outlet-b' => ['_base' => '15.00'],
    ], false, []);

    expect($rows)->toBe([
        ['outlet_id' => 'outlet-a', 'variant_key' => '', 'selling_price' => '12.50'],
        ['outlet_id' => 'outlet-b', 'variant_key' => '', 'selling_price' => '15.00'],
    ]);
});

it('round trips variant outlet prices through the form state', function () {
    $existing = [
        ['outlet_id' => 'outlet-a', 'variant_key' => 'small', 'selling_price' => '8.00'],
        ['outlet_id' => 'outlet-a', 'variant_key' => 'large', 'selling_price' => '10.00'],
    ];

    $values = FilamentItemResource::outletPriceValues($existing);
    $rows = FilamentItemResource::outletPriceOverrides($values, true, [
        ['id' => 'small', 'name' => 'Small'],
        ['id' => 'large', 'name' => 'Large'],
    ]);

    expect($rows)->toBe($existing);
});

it('derives missing outlet prices from their existing base price or leaves them open', function () {
    expect(FilamentItemResource::outletPriceDefault('12.5'))->toBe('12.50')
        ->and(FilamentItemResource::outletPriceDefault(0))->toBe('0.00')
        ->and(FilamentItemResource::outletPriceDefault(null))->toBeNull();
});

it('fills every new outlet from the base price without overwriting an open price', function () {
    $values = FilamentItemResource::fillMissingOutletPriceValues(
        ['outlet-a' => ['_base' => null]],
        ['outlet-a', 'outlet-b'],
        false,
        [],
        '10',
    );

    expect($values)->toBe([
        'outlet-a' => ['_base' => null],
        'outlet-b' => ['_base' => '10.00'],
    ]);
});

it('initializes every selected outlet from the base price', function () {
    $values = FilamentItemResource::fillMissingOutletPriceValues(
        [],
        ['outlet-a', 'outlet-b'],
        false,
        [],
        '8',
    );

    expect($values)->toBe([
        'outlet-a' => ['_base' => '8.00'],
        'outlet-b' => ['_base' => '8.00'],
    ]);
});

it('initializes every selected outlet as open price when no base price exists', function () {
    $values = FilamentItemResource::fillMissingOutletPriceValues(
        [],
        ['outlet-a', 'outlet-b'],
        false,
        [],
        null,
    );

    expect($values)->toBe([
        'outlet-a' => ['_base' => null],
        'outlet-b' => ['_base' => null],
    ]);
});

it('registers unit and packaging as the combo management resource', function () {
    expect(ComboSetResource::getModel())
        ->toBe(Item::class)
        ->and(collect(ComboSetResource::getNavigationItems())->map(fn ($item) => $item->getLabel()))
        ->toContain('Combo and Bundling');
});

it('maps checklist selections back to saved combo choices', function () {
    expect(ComboSetResource::packagingSetsFromForm([[
        'id' => 'set-pasta',
        'name' => 'Pasta',
        'selection_count' => 2,
        'choice_ids' => ['pasta-bolognese' => 'choice-pasta'],
        'selected_item_ids' => ['pasta-bolognese', 'pasta-mac-cheese'],
    ]]))->toBe([[
        'id' => 'set-pasta',
        'name' => 'Pasta',
        'selection_count' => 2,
        'choices' => [
            ['id' => 'choice-pasta', 'unit_item_id' => 'pasta-bolognese'],
            ['id' => null, 'unit_item_id' => 'pasta-mac-cheese'],
        ],
    ]]);
});

it('includes a combo selection snapshot in the sale item API payload', function () {
    $saleItem = new SaleItem([
        'item_id' => 'combo-western',
        'packaging_selection_json' => [
            [
                'item_packaging_set_id' => 'set-pasta',
                'choices' => [
                    ['unit_item_id' => 'pasta-bolognese', 'variant_option_id' => 'spaghetti'],
                    ['unit_item_id' => 'pasta-mac-cheese'],
                ],
            ],
        ],
    ]);

    $payload = (new SaleItemResource($saleItem))->toArray(new Request);

    expect($payload['packaging_selection_json'])->toBe(json_encode([
        [
            'item_packaging_set_id' => 'set-pasta',
            'choices' => [
                ['unit_item_id' => 'pasta-bolognese', 'variant_option_id' => 'spaghetti'],
                ['unit_item_id' => 'pasta-mac-cheese'],
            ],
        ],
    ]));
});
