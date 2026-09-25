<?php

use App\Filament\Imports\ItemImporter;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

function makeItemImporter(): ItemImporter
{
    return new ItemImporter(new Import, [], []);
}

function callImporterMethod(ItemImporter $importer, string $method, mixed ...$arguments): mixed
{
    $reflection = new ReflectionMethod($importer, $method);

    return $reflection->invoke($importer, ...$arguments);
}

it('retains matching variant identities and inventory references during import', function () {
    $existingVariants = [[
        'id' => '01JOLDVARIANT00000000000000',
        'name' => 'Small',
        'price' => 5.00,
        'cost' => 2.00,
        'sku' => 'COFFEE-S',
        'barcode' => '1001',
        'inventory_id' => '01JOLDINVENTORY000000000000',
    ]];

    $variant = callImporterMethod(makeItemImporter(), 'buildVariant', [
        'variant_name' => 'Small cup',
        'variant_price' => '6.50',
        'variant_cost' => '2.50',
        'variant_sku' => 'COFFEE-S',
        'variant_barcode' => '1001',
    ], $existingVariants);

    expect($variant['id'])->toBe($existingVariants[0]['id'])
        ->and($variant['inventory_id'])->toBe($existingVariants[0]['inventory_id'])
        ->and($variant['name'])->toBe('Small cup')
        ->and($variant['price'])->toBe(6.50);
});

it('keeps the existing price and cost when a matching variant row leaves them blank', function () {
    $existingVariants = [['id' => '01JVARIANT0000000000000000', 'name' => 'Small', 'price' => 5.00, 'cost' => 2.00, 'sku' => '', 'barcode' => '', 'inventory_id' => null]];

    $variant = callImporterMethod(makeItemImporter(), 'buildVariant', ['variant_name' => 'Small', 'variant_price' => null], $existingVariants);

    expect($variant['id'])->toBe('01JVARIANT0000000000000000')
        ->and($variant['price'])->toBe(5.00)
        ->and($variant['cost'])->toBe(2.00);
});

it('creates a new variant identity when nothing matches', function () {
    $variant = callImporterMethod(makeItemImporter(), 'buildVariant', ['variant_name' => 'Large', 'variant_price' => '7'], [
        ['id' => '01JVARIANT0000000000000000', 'name' => 'Small', 'price' => 5.0, 'cost' => 0.0, 'sku' => '', 'barcode' => '', 'inventory_id' => null],
    ]);

    expect($variant['id'])->not->toBe('01JVARIANT0000000000000000')
        ->and($variant['id'])->toHaveLength(26)
        ->and($variant['price'])->toBe(7.0)
        ->and($variant['cost'])->toBe(0.0)
        ->and($variant['inventory_id'])->toBeNull();
});

it('replaces the variant with the same id and appends a new one, never dropping the others', function () {
    $small = ['id' => 'a', 'name' => 'Small', 'price' => 5.0];
    $medium = ['id' => 'b', 'name' => 'Medium', 'price' => 6.0];
    $importer = makeItemImporter();

    $updated = callImporterMethod($importer, 'mergeVariant', [$small, $medium], ['id' => 'a', 'name' => 'Small', 'price' => 5.5]);
    $appended = callImporterMethod($importer, 'mergeVariant', [$small, $medium], ['id' => 'c', 'name' => 'Large', 'price' => 7.0]);

    expect($updated)->toHaveCount(2)
        ->and($updated[0]['price'])->toBe(5.5)
        ->and($updated[1])->toBe($medium)
        ->and($appended)->toHaveCount(3)
        ->and($appended[2]['name'])->toBe('Large');
});

it('accepts only explicit tracking values', function () {
    $importer = makeItemImporter();

    expect(callImporterMethod($importer, 'parseTrackingEnabled', ['enable_inventory' => 'yes']))->toBeTrue()
        ->and(callImporterMethod($importer, 'parseTrackingEnabled', ['enable_inventory' => '1']))->toBeTrue()
        ->and(callImporterMethod($importer, 'parseTrackingEnabled', ['enable_inventory' => '0']))->toBeFalse()
        ->and(callImporterMethod($importer, 'parseTrackingEnabled', ['enable_inventory' => 'false']))->toBeFalse()
        ->and(callImporterMethod($importer, 'parseTrackingEnabled', ['enable_inventory' => null]))->toBeNull()
        ->and(callImporterMethod($importer, 'parseTrackingEnabled', []))->toBeNull();
});

it('matches pipe-separated names ignoring case and spacing', function () {
    $available = new Collection(['Main Outlet' => 1, 'Branch 1' => 2, 'Branch 2' => 3]);

    $ids = callImporterMethod(makeItemImporter(), 'matchNames', $available, 'main outlet | BRANCH 2 |main outlet', 'outlets', 'Outlets');

    expect($ids)->toBe([1, 3]);
});

it('rejects a row that names something that does not exist, listing every missing name', function () {
    $available = new Collection(['Main Outlet' => 1]);

    try {
        callImporterMethod(makeItemImporter(), 'matchNames', $available, 'Main Outlet|Nowhere|Elsewhere', 'outlets', 'Outlets');
        $this->fail('Expected a ValidationException.');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey('outlets')
            ->and($exception->errors()['outlets'][0])->toBe('Outlets not found: Nowhere, Elsewhere.');
    }
});

it('rejects variant columns that have no variant name', function () {
    $importer = makeItemImporter();

    expect(fn () => callImporterMethod($importer, 'assertNoOrphanVariantColumns', ['variant_price' => '3.00', 'variant_name' => null]))
        ->toThrow(ValidationException::class, 'Variant Name is required');

    callImporterMethod($importer, 'assertNoOrphanVariantColumns', ['variant_price' => null, 'variant_name' => null]);
});

it('explains database errors instead of leaving the reason blank', function (string $message, string $expected) {
    expect(callImporterMethod(makeItemImporter(), 'formatErrorMessage', new RuntimeException($message)))->toBe($expected);
})->with([
    'mysql sku' => ["SQLSTATE[23000]: Duplicate entry 'A1' for key 'items_sku_unique'", "SKU 'A1' already exists"],
    'mysql barcode' => ["SQLSTATE[23000]: Duplicate entry '123' for key 'items_barcode_unique'", "Barcode '123' already exists"],
    'postgres unique' => ['SQLSTATE[23505]: Unique violation: 7 ERROR: duplicate key value violates unique constraint "items_sku_unique" DETAIL: Key (sku)=(A1) already exists.', "Duplicate value 'A1' for sku"],
    'postgres not null' => ['SQLSTATE[23502]: Not null violation: 7 ERROR: null value in column "name" of relation "items" violates not-null constraint', "Required field 'name' is missing"],
    'postgres too long' => ['SQLSTATE[22001]: value too long for type character varying(255)', 'A value is too long for its column'],
    'foreign key' => ['SQLSTATE[23503]: insert violates foreign key constraint "items_category_id_foreign"', 'Invalid reference - related record not found'],
]);

it('never returns an empty reason', function () {
    expect(callImporterMethod(makeItemImporter(), 'formatErrorMessage', new RuntimeException('')))->toBe('RuntimeException');
});

it('tells the user to repeat the item name on every variant row', function () {
    expect(makeItemImporter()->getValidationMessages()['item_name.required'])->toContain('every row');
});

/**
 * Mirrors Laravel's Worker::markJobAsFailedIfAlreadyExceedsMaxAttempts exactly: a chunk that
 * Filament's WithoutOverlapping lock released back to the queue (because a sibling chunk of the
 * same import was already running) is popped again as attempt #2. Without a future retryUntil,
 * this is judged solely against --tries, and a low --tries (this project's dev script uses 1)
 * discards the chunk before it has processed a single row.
 */
function wouldBeDiscardedBeforeRunning(?DateTimeInterface $retryUntil, int $attempts, int $maxTries): bool
{
    if ($retryUntil && time() <= $retryUntil->getTimestamp()) {
        return false;
    }

    return ! (! $retryUntil && ($maxTries === 0 || $attempts <= $maxTries));
}

it('keeps a chunk alive after WithoutOverlapping releases it once, even on a low --tries worker', function () {
    $retryUntil = makeItemImporter()->getJobRetryUntil();

    // Attempt #2: the chunk's first pop lost the lock race against a sibling chunk of the same
    // import and was released; this is the very next pop, before it has run any of its rows.
    expect(wouldBeDiscardedBeforeRunning($retryUntil, attempts: 2, maxTries: 1))->toBeFalse();
});

it('documents why returning null from getJobRetryUntil silently drops most of a large import', function () {
    // The bug this project shipped: relying only on --tries=1 (this project's dev script) with
    // no retryUntil kills a chunk the moment it loses the lock race once -- before any row runs.
    expect(wouldBeDiscardedBeforeRunning(retryUntil: null, attempts: 2, maxTries: 1))->toBeTrue();
});
