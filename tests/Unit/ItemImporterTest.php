<?php

use App\Filament\Imports\ItemImporter;
use App\Models\Item;

function callImporterMethod(ItemImporter $importer, string $method, mixed ...$arguments): mixed
{
    $reflection = new ReflectionMethod($importer, $method);

    return $reflection->invoke($importer, ...$arguments);
}

it('retains matching variant identities and inventory references during import', function () {
    $importer = new ItemImporter;
    $existingVariants = [[
        'id' => '01JOLDVARIANT00000000000000',
        'name' => 'Small',
        'price' => 5.00,
        'cost' => 2.00,
        'sku' => 'COFFEE-S',
        'barcode' => '1001',
        'inventory_id' => '01JOLDINVENTORY000000000000',
    ]];

    $variants = callImporterMethod($importer, 'buildVariants', [[
        'variant_name' => 'Small cup',
        'variant_price' => '6.50',
        'variant_cost' => '2.50',
        'variant_sku' => 'COFFEE-S',
        'variant_barcode' => '1001',
    ]], $existingVariants);

    expect($variants)->toHaveCount(1)
        ->and($variants[0]['id'])->toBe($existingVariants[0]['id'])
        ->and($variants[0]['inventory_id'])->toBe($existingVariants[0]['inventory_id'])
        ->and($variants[0]['name'])->toBe('Small cup')
        ->and($variants[0]['price'])->toBe(6.50);
});

it('detects variant changes without treating inventory references as item changes', function () {
    $importer = new ItemImporter;
    $item = new Item([
        'variant_option_json' => [[
            'id' => '01JVARIANT0000000000000000',
            'name' => 'Small',
            'price' => 5.00,
            'cost' => 0.00,
            'sku' => '',
            'barcode' => '',
            'inventory_id' => '01JINVENTORY00000000000000',
        ]],
    ]);

    $unchanged = callImporterMethod($importer, 'getChanges', $item, [
        'variant_option_json' => [[
            'id' => '01JVARIANT0000000000000000',
            'name' => 'Small',
            'price' => 5.00,
            'cost' => 0.00,
            'sku' => '',
            'barcode' => '',
            'inventory_id' => null,
        ]],
    ]);
    $changed = callImporterMethod($importer, 'getChanges', $item, [
        'variant_option_json' => [[
            'id' => '01JVARIANT0000000000000000',
            'name' => 'Large',
            'price' => 6.00,
            'inventory_id' => '01JINVENTORY00000000000000',
        ]],
    ]);

    expect($unchanged)->toBe([])
        ->and($changed)->toHaveKey('Variants')
        ->and($changed['Variants']['old'])->toBe('1 variants')
        ->and($changed['Variants']['new'])->toBe('1 variants');
});

it('accepts only explicit tracking values', function () {
    $importer = new ItemImporter;

    expect(callImporterMethod($importer, 'parseTrackingEnabled', ['enable_inventory' => 'yes']))->toBeTrue()
        ->and(callImporterMethod($importer, 'parseTrackingEnabled', ['enable_inventory' => '0']))->toBeFalse()
        ->and(callImporterMethod($importer, 'parseTrackingEnabled', ['enable_inventory' => '']))->toBeNull();
});
