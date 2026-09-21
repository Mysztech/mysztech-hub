<?php

use App\Filament\Customer\Resources\ImportResource;
use App\Filament\Customer\Resources\ImportResource\Pages\ListImports;
use App\Filament\Customer\Resources\ImportResource\Pages\ViewImport;
use App\Filament\Customer\Resources\Items\Pages\ListItems;
use App\Filament\Imports\ItemImporter;
use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use App\Services\DataChangeEventService;
use Filament\Actions\Imports\Jobs\ImportCsv;
use Filament\Actions\Imports\Models\Import;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

/*
 * These drive the real ItemImporter (and Filament's ImportCsv job) row by row. They build
 * a small bare schema, so they only run on an empty SQLite database and never touch a
 * real one.
 */

beforeEach(function () {
    if (DB::getDriverName() !== 'sqlite' || Schema::hasTable('items')) {
        $this->markTestSkipped('Needs an empty SQLite database.');
    }

    (require database_path('migrations/2024_05_21_181138_create_permission_tables.php'))->up();
    (require database_path('migrations/2025_11_11_022842_create_deleted_models_table.php'))->up();
    (require database_path('migrations/2026_05_17_000000_create_deleted_pivots_table.php'))->up();

    Schema::create('users', function ($table) {
        $table->id();
        $table->string('name')->nullable();
        $table->string('email')->nullable();
        $table->string('password')->nullable();
        $table->timestamps();
    });
    (require database_path('migrations/2025_01_09_114635_create_imports_table.php'))->up();
    (require database_path('migrations/2025_01_09_114637_create_failed_import_rows_table.php'))->up();
    (require database_path('migrations/2026_09_21_000000_add_processing_status_to_imports_table.php'))->up();

    Schema::create('staff', function ($table) {
        $table->string('id')->primary();
        $table->unsignedBigInteger('user_id')->nullable();
        $table->string('company_id')->nullable();
        $table->timestamps();
    });
    Schema::create('outlets', function ($table) {
        $table->string('id')->primary();
        $table->string('company_id')->nullable();
        $table->string('name');
        $table->timestamps();
    });
    Schema::create('outlet_staff', function ($table) {
        $table->string('staff_id');
        $table->string('outlet_id');
        $table->timestamps();
    });
    Schema::create('categories', function ($table) {
        $table->string('id')->primary();
        $table->string('company_id')->nullable();
        $table->string('name');
        $table->string('color')->nullable();
        $table->timestamps();
    });
    Schema::create('item_representations', function ($table) {
        $table->string('id')->primary();
        $table->string('color')->nullable();
        $table->integer('shape')->nullable();
        $table->boolean('use_image')->default(false);
        $table->timestamps();
    });
    Schema::create('items', function ($table) {
        $table->string('id')->primary();
        $table->string('name');
        $table->string('category_id')->nullable();
        $table->json('variant_option_json')->nullable();
        $table->boolean('variants_enabled')->default(false);
        $table->string('barcode')->nullable();
        $table->text('description')->nullable();
        $table->integer('sold_by')->nullable();
        $table->string('unit')->nullable();
        $table->string('sku')->nullable();
        $table->decimal('price', 12, 2)->nullable();
        $table->decimal('cost', 12, 2)->nullable();
        $table->string('item_representation_id')->nullable();
        $table->integer('required_modifier_num')->nullable();
        $table->boolean('tracking_enabled')->default(false);
        $table->string('inventory_id')->nullable();
        $table->timestamps();
    });
    Schema::create('item_outlet', function ($table) {
        $table->string('id')->nullable();
        $table->string('item_id');
        $table->string('outlet_id');
        $table->timestamps();
    });
    Schema::create('taxes', function ($table) {
        $table->string('id')->primary();
        $table->string('name');
        $table->timestamps();
    });
    Schema::create('outlet_tax', function ($table) {
        $table->string('id')->nullable();
        $table->string('tax_id');
        $table->string('outlet_id');
        $table->timestamps();
    });
    Schema::create('item_tax', function ($table) {
        $table->string('id')->nullable();
        $table->string('item_id');
        $table->string('tax_id');
        $table->timestamps();
    });

    $this->companyId = (string) Str::ulid();
    $this->mainOutlet = (string) Str::ulid();
    $this->branchOutlet = (string) Str::ulid();
    $staffId = (string) Str::ulid();

    $this->user = User::forceCreate(['name' => 'Importer', 'email' => 'importer@example.test', 'password' => 'x']);

    DB::table('staff')->insert(['id' => $staffId, 'user_id' => $this->user->id, 'company_id' => $this->companyId]);
    DB::table('outlets')->insert([
        ['id' => $this->mainOutlet, 'company_id' => $this->companyId, 'name' => 'Main Outlet'],
        ['id' => $this->branchOutlet, 'company_id' => $this->companyId, 'name' => 'Branch 1'],
    ]);
    DB::table('outlet_staff')->insert([
        ['staff_id' => $staffId, 'outlet_id' => $this->mainOutlet],
        ['staff_id' => $staffId, 'outlet_id' => $this->branchOutlet],
    ]);

    $this->import = Import::forceCreate([
        'file_name' => 'items.csv',
        'file_path' => 'imports/items.csv',
        'importer' => ItemImporter::class,
        'total_rows' => 0,
        'processed_rows' => 0,
        'successful_rows' => 0,
        'user_id' => $this->user->id,
    ]);

    $this->columnMap = collect(ItemImporter::getColumns())
        ->mapWithKeys(fn ($column) => [$column->getName() => $column->getLabel()])
        ->all();

    auth()->setUser($this->user);
});

afterEach(function () {
    auth()->forgetGuards();
    Schema::dropAllTables();
});

/**
 * Run rows through Filament's real chunk job (one shared transaction, per-row failure capture).
 *
 * @param  array<int, array<string, string>>  $rows  keyed by CSV header
 * @param  array<string, mixed>  $options  the import modal's options
 */
function runImport(object $test, array $rows, array $options = ['updateExisting' => true]): Import
{
    $test->import->update(['total_rows' => count($rows)]);

    (new ImportCsv($test->import, $rows, $test->columnMap, $options))->handle();

    return $test->import->fresh();
}

/**
 * Make everything imported so far look like it existed before the import being tested.
 */
function ageExistingItems(): void
{
    Item::withoutGlobalScopes()->update(['created_at' => now()->subDay()]);
}

it('imports a simple item, creating its category and attaching every outlet', function () {
    $import = runImport($this, [[
        'Item Name' => 'Burger', 'Category' => 'Food', 'SKU' => 'FOOD-1', 'Selling Price' => '12.50',
        'Cost Price' => '6', 'Sold By' => '1', 'Outlets' => 'All Outlets',
    ]]);

    $item = Item::withoutGlobalScopes()->firstWhere('name', 'Burger');

    expect($import->successful_rows)->toBe(1)
        ->and($import->failedRows)->toHaveCount(0)
        ->and((float) $item->price)->toBe(12.5)
        ->and((float) $item->cost)->toBe(6.0)
        ->and($item->variants_enabled)->toBeFalse()
        ->and($item->item_representation_id)->not->toBeNull()
        ->and(Category::withoutGlobalScopes()->firstWhere('name', 'Food')->company_id)->toBe($this->companyId)
        ->and($item->outlets()->withoutGlobalScopes()->pluck('outlets.id')->sort()->values()->all())
        ->toBe(collect([$this->mainOutlet, $this->branchOutlet])->sort()->values()->all());
});

it('merges variant rows into one item, and a repeated row updates instead of duplicating', function () {
    runImport($this, [
        ['Item Name' => 'Coffee', 'Category' => 'Beverages', 'Outlets' => 'All Outlets'],
        ['Item Name' => 'Coffee', 'Variant Name' => 'Small', 'Variant Price' => '3', 'Variant Cost' => '1.2', 'Variant SKU' => 'COF-S', 'Outlets' => 'All Outlets'],
        ['Item Name' => 'Coffee', 'Variant Name' => 'Large', 'Variant Price' => '5', 'Variant SKU' => 'COF-L', 'Outlets' => 'All Outlets'],
    ]);

    $coffee = Item::withoutGlobalScopes()->where('name', 'Coffee')->get();
    $variants = $coffee->first()->variant_option_json;

    expect($coffee)->toHaveCount(1)
        ->and($coffee->first()->variants_enabled)->toBeTrue()
        ->and(array_column($variants, 'name'))->toBe(['Small', 'Large'])
        ->and($variants[0]['price'])->toEqual(3.0)
        ->and($variants[0]['cost'])->toEqual(1.2);

    $smallId = $variants[0]['id'];

    // Re-importing one variant changes only that variant and keeps the other.
    runImport($this, [
        ['Item Name' => 'Coffee', 'Variant Name' => 'Small', 'Variant Price' => '3.5', 'Variant SKU' => 'COF-S'],
    ]);

    $variants = Item::withoutGlobalScopes()->firstWhere('name', 'Coffee')->variant_option_json;

    expect(Item::withoutGlobalScopes()->where('name', 'Coffee')->count())->toBe(1)
        ->and($variants)->toHaveCount(2)
        ->and($variants[0]['id'])->toBe($smallId)
        ->and($variants[0]['price'])->toEqual(3.5)
        ->and($variants[0]['cost'])->toEqual(1.2)
        ->and($variants[1]['name'])->toBe('Large');
});

it('does not overwrite existing values with empty cells', function () {
    runImport($this, [['Item Name' => 'Tea', 'SKU' => 'TEA-1', 'Selling Price' => '4', 'Description' => 'Hot tea', 'Outlets' => 'All Outlets']]);
    runImport($this, [['Item Name' => 'Tea', 'SKU' => 'TEA-1', 'Selling Price' => '4.5']]);

    $tea = Item::withoutGlobalScopes()->firstWhere('name', 'Tea');

    expect((float) $tea->price)->toBe(4.5)
        ->and($tea->description)->toBe('Hot tea');
});

it('records the reason for every failed row and still imports the good ones', function () {
    $import = runImport($this, [
        ['Item Name' => 'Good Item', 'Selling Price' => '1', 'Outlets' => 'All Outlets'],
        ['Item Name' => 'Bad Outlet', 'Outlets' => 'Nowhere|Main Outlet'],
        ['Item Name' => 'Bad Tax', 'Taxes' => 'Ghost Tax', 'Outlets' => 'All Outlets'],
        ['Item Name' => 'Bad Price', 'Selling Price' => 'abc', 'Outlets' => 'All Outlets'],
        ['Item Name' => '', 'Variant Name' => 'Small'],
        ['Item Name' => 'Bad Sold By', 'Sold By' => '9'],
        ['Item Name' => 'Orphan', 'Variant Price' => '3'],
    ]);

    $reasons = $import->failedRows->pluck('validation_error', 'data.Item Name');

    expect($import->total_rows)->toBe(7)
        ->and($import->successful_rows)->toBe(1)
        ->and($import->getFailedRowsCount())->toBe(6)
        ->and($import->failedRows)->toHaveCount(6)
        ->and($import->failedRows->every(fn ($row) => filled($row->validation_error)))->toBeTrue()
        ->and($reasons['Bad Outlet'])->toBe('Outlets not found: Nowhere.')
        ->and($reasons['Bad Tax'])->toStartWith('Taxes not found: Ghost Tax')
        ->and($reasons['Bad Price'])->toContain('number')
        ->and($reasons[''])->toBe('Item Name is required on every row (repeat it on each variant row).')
        ->and($reasons['Bad Sold By'])->toBe('Sold By must be 1 (item) or 2 (measurement).')
        ->and($reasons['Orphan'])->toBe('Variant Name is required when a variant price, cost, SKU or barcode is given.')
        ->and(Item::withoutGlobalScopes()->pluck('name')->all())->toBe(['Good Item']);
});

it('matches an existing item by SKU, then barcode, then name, and updates it', function () {
    runImport($this, [['Item Name' => 'Original', 'SKU' => 'SKU-1', 'Barcode' => '111', 'Selling Price' => '1', 'Outlets' => 'All Outlets']]);
    runImport($this, [['Item Name' => 'Renamed by sku', 'SKU' => 'SKU-1', 'Selling Price' => '2']]);
    runImport($this, [['Item Name' => 'Renamed by barcode', 'Barcode' => '111', 'Selling Price' => '3']]);

    $items = Item::withoutGlobalScopes()->get();

    expect($items)->toHaveCount(1)
        ->and($items->first()->name)->toBe('Renamed by barcode')
        ->and((float) $items->first()->price)->toBe(3.0);
});

it('rejects a barcode that belongs to a different item', function () {
    runImport($this, [
        ['Item Name' => 'Item A', 'SKU' => 'A-1', 'Barcode' => '111', 'Outlets' => 'All Outlets'],
        ['Item Name' => 'Item B', 'SKU' => 'B-1', 'Barcode' => '222', 'Outlets' => 'All Outlets'],
    ]);

    // Matches Item B by SKU but carries Item A's barcode.
    $import = runImport($this, [
        ['Item Name' => 'Item B', 'SKU' => 'B-1', 'Barcode' => '111', 'Outlets' => 'All Outlets'],
    ]);

    expect($import->failedRows)->toHaveCount(1)
        ->and($import->failedRows->first()->validation_error)->toContain('Barcode validation failed')
        ->and($import->failedRows->first()->validation_error)->toContain("Item barcode '111'")
        ->and(Item::withoutGlobalScopes()->firstWhere('name', 'Item B')->barcode)->toBe('222');
});

it('rejects a variant barcode that another item already uses, or another variant of the same item', function () {
    runImport($this, [
        ['Item Name' => 'Item A', 'SKU' => 'A-1', 'Barcode' => '111', 'Outlets' => 'All Outlets'],
        ['Item Name' => 'Coffee', 'Variant Name' => 'Small', 'Variant SKU' => 'COF-S', 'Variant Barcode' => '500', 'Outlets' => 'All Outlets'],
        ['Item Name' => 'Coffee', 'Variant Name' => 'Large', 'Variant SKU' => 'COF-L', 'Variant Barcode' => '600'],
    ]);

    $import = runImport($this, [
        // A new variant reusing Item A's barcode.
        ['Item Name' => 'Coffee', 'Variant Name' => 'Medium', 'Variant SKU' => 'COF-M', 'Variant Barcode' => '111'],
        // Matches Small by SKU but carries Large's barcode.
        ['Item Name' => 'Coffee', 'Variant Name' => 'Small', 'Variant SKU' => 'COF-S', 'Variant Barcode' => '600'],
    ]);

    $reasons = $import->failedRows->pluck('validation_error')->implode("\n");
    $variants = Item::withoutGlobalScopes()->firstWhere('name', 'Coffee')->variant_option_json;

    expect($import->failedRows)->toHaveCount(2)
        ->and($reasons)->toContain("Variant barcode '111' (variant: Medium)")
        ->and($reasons)->toContain("Variant barcode '600' is already used by another variant")
        ->and(array_column($variants, 'name'))->toBe(['Small', 'Large'])
        ->and(array_column($variants, 'barcode'))->toBe(['500', '600']);
});

it('matches an existing variant by SKU, then barcode, then name', function () {
    runImport($this, [['Item Name' => 'Coffee', 'Variant Name' => 'Small', 'Variant SKU' => 'COF-S', 'Variant Barcode' => '500', 'Variant Price' => '3', 'Outlets' => 'All Outlets']]);
    runImport($this, [['Item Name' => 'Coffee', 'Variant Name' => 'Small (renamed)', 'Variant SKU' => 'COF-S', 'Variant Price' => '4']]);
    runImport($this, [['Item Name' => 'Coffee', 'Variant Name' => 'Small (again)', 'Variant Barcode' => '500', 'Variant Price' => '5']]);

    $variants = Item::withoutGlobalScopes()->firstWhere('name', 'Coffee')->variant_option_json;

    expect($variants)->toHaveCount(1)
        ->and($variants[0]['name'])->toBe('Small (again)')
        ->and($variants[0]['price'])->toEqual(5);
});

it('skips empty spreadsheet rows instead of failing them', function () {
    $import = runImport($this, [
        ['Item Name' => 'Real', 'Outlets' => 'All Outlets'],
        ['Item Name' => '', 'Category' => '', 'SKU' => ''],
    ]);

    expect($import->successful_rows)->toBe(2)
        ->and($import->failedRows)->toHaveCount(0);
});

it('rolls back everything a row wrote when it fails part way, with a readable reason', function () {
    // Enabling inventory needs tables this bare schema does not have, so the row fails
    // AFTER the item, its category, outlets and representation were already written.
    $import = runImport($this, [
        ['Item Name' => 'Half Done', 'Category' => 'Ghost Category', 'Enable Inventory' => '1', 'Outlets' => 'All Outlets'],
        ['Item Name' => 'After It', 'Outlets' => 'All Outlets'],
    ]);

    expect($import->successful_rows)->toBe(1)
        ->and($import->failedRows)->toHaveCount(1)
        ->and($import->failedRows->first()->validation_error)->not->toBeEmpty()
        ->and(Item::withoutGlobalScopes()->where('name', 'Half Done')->exists())->toBeFalse()
        ->and(Category::withoutGlobalScopes()->where('name', 'Ghost Category')->exists())->toBeFalse()
        ->and(DB::table('item_representations')->count())->toBe(1)
        ->and(Item::withoutGlobalScopes()->where('name', 'After It')->exists())->toBeTrue();
});

it('does not broadcast while a row is being imported', function () {
    $importer = new ItemImporter($this->import, $this->columnMap, []);
    $seen = null;

    Item::creating(function () use (&$seen) {
        $seen = DataChangeEventService::isSuppressed();
    });

    $importer(['Item Name' => 'Quiet', 'Outlets' => 'All Outlets']);

    expect($seen)->toBeTrue()
        ->and(DataChangeEventService::isSuppressed())->toBeFalse();
});

it('reports a user without a company instead of failing with no reason', function () {
    DB::table('staff')->where('user_id', $this->user->id)->update(['company_id' => null]);

    $importer = new ItemImporter($this->import, $this->columnMap, []);

    expect(fn () => $importer(['Item Name' => 'Nobody', 'Outlets' => 'All Outlets']))
        ->toThrow(ValidationException::class, 'not linked to a company');
});

/**
 * Sign the importing user in to the customer panel with access to the import history.
 */
function openCustomerPanel(object $test): void
{
    foreach (['web::access_back_office', 'web::edit_general_settings'] as $permission) {
        Permission::create(['name' => $permission, 'guard_name' => 'web']);
    }

    $test->user->givePermissionTo(['web::access_back_office', 'web::edit_general_settings']);

    Filament::setCurrentPanel(Filament::getPanel('customer'));
}

it('shows every failed row, with its full reason and data, on the import history page', function () {
    openCustomerPanel($this);

    $rows = [['Item Name' => 'Good Item', 'Outlets' => 'All Outlets']];
    foreach (range(1, 12) as $number) {
        $rows[] = ['Item Name' => "Broken {$number}", 'Outlets' => "Nowhere {$number}", 'SKU' => "SKU-{$number}"];
    }

    $import = runImport($this, $rows);
    $import->update(['processing_status' => 'completed', 'completed_at' => now()]);

    $page = Livewire::actingAs($this->user)
        ->test(ViewImport::class, ['record' => $import->getKey()])
        ->assertSuccessful()
        ->assertSee('Showing all 12 failed rows')
        ->assertSee('Failed row 12')
        ->assertSee('Outlets not found: Nowhere 1.')
        ->assertSee('Outlets not found: Nowhere 12.')
        ->assertSee('SKU-12');

    expect($import->fresh()->getFailedRowsCount())->toBe(12);
});

it('only lets a user open their own imports', function () {
    openCustomerPanel($this);

    $other = User::forceCreate(['name' => 'Other', 'email' => 'other@example.test', 'password' => 'x']);
    $foreign = Import::forceCreate([
        'file_name' => 'theirs.csv', 'file_path' => 'imports/theirs.csv', 'importer' => ItemImporter::class,
        'total_rows' => 1, 'processed_rows' => 1, 'successful_rows' => 1, 'user_id' => $other->id,
    ]);

    Livewire::actingAs($this->user)
        ->test(ListImports::class)
        ->assertSuccessful()
        ->assertSee('items.csv')
        ->assertDontSee('theirs.csv');

    expect(fn () => Livewire::actingAs($this->user)
        ->test(ViewImport::class, ['record' => $foreign->getKey()]))
        ->toThrow(ModelNotFoundException::class);
});

it('offers the import on the items page and disables it while one is running', function () {
    openCustomerPanel($this);
    Permission::create(['name' => 'web::manage_item', 'guard_name' => 'web']);
    $this->user->givePermissionTo('web::manage_item');
    $this->import->update(['processing_status' => 'completed', 'completed_at' => now()]);

    Livewire::actingAs($this->user)
        ->test(ListItems::class)
        ->assertSuccessful()
        ->assertActionVisible('import')
        ->assertActionEnabled('import')
        ->assertActionHidden('viewActiveImports');

    $this->import->update(['processing_status' => 'processing']);

    Livewire::actingAs($this->user)
        ->test(ListItems::class)
        ->assertActionDisabled('import')
        ->assertActionVisible('viewActiveImports');
});

it('rejects rows for items that already exist unless updating is allowed', function () {
    runImport($this, [['Item Name' => 'Tea', 'SKU' => 'TEA-1', 'Barcode' => '900', 'Selling Price' => '4', 'Outlets' => 'All Outlets']]);
    ageExistingItems();

    $import = runImport($this, [
        ['Item Name' => 'Tea', 'Selling Price' => '9'],
        ['Item Name' => 'Tea again', 'SKU' => 'TEA-1', 'Selling Price' => '9'],
        ['Item Name' => 'Tea barcode', 'Barcode' => '900', 'Selling Price' => '9'],
        ['Item Name' => 'Coffee', 'Selling Price' => '3', 'Outlets' => 'All Outlets'],
    ], []);

    $reasons = $import->failedRows->pluck('validation_error')->all();
    $tea = Item::withoutGlobalScopes()->firstWhere('sku', 'TEA-1');

    expect($reasons)->toHaveCount(3)
        ->and($reasons[0])->toContain("name 'Tea' already exists")
        ->and($reasons[0])->toContain('Update existing items')
        ->and($reasons[1])->toContain("SKU 'TEA-1' already exists")
        ->and($reasons[2])->toContain("barcode '900' already exists")
        ->and($tea->name)->toBe('Tea')
        ->and((float) $tea->price)->toBe(4.0)
        ->and(Item::withoutGlobalScopes()->where('name', 'Coffee')->exists())->toBeTrue();
});

it('updates existing items when updating is allowed', function () {
    runImport($this, [['Item Name' => 'Tea', 'SKU' => 'TEA-1', 'Selling Price' => '4', 'Outlets' => 'All Outlets']]);
    ageExistingItems();

    $import = runImport($this, [['Item Name' => 'Tea', 'Selling Price' => '9']], ['updateExisting' => true]);

    expect($import->failedRows)->toHaveCount(0)
        ->and(Item::withoutGlobalScopes()->count())->toBe(1)
        ->and((float) Item::withoutGlobalScopes()->firstWhere('name', 'Tea')->price)->toBe(9.0);
});

it('still merges the parent and variant rows of one item created by the same import', function () {
    $import = runImport($this, [
        ['Item Name' => 'Coffee', 'Category' => 'Beverages', 'Outlets' => 'All Outlets'],
        ['Item Name' => 'Coffee', 'Variant Name' => 'Small', 'Variant Price' => '3', 'Outlets' => 'All Outlets'],
        ['Item Name' => 'Coffee', 'Variant Name' => 'Large', 'Variant Price' => '5', 'Outlets' => 'All Outlets'],
    ], []);

    expect($import->failedRows)->toHaveCount(0)
        ->and(Item::withoutGlobalScopes()->count())->toBe(1)
        ->and(Item::withoutGlobalScopes()->first()->variant_option_json)->toHaveCount(2);
});

it('rejects variant rows for a pre-existing item unless updating is allowed', function () {
    runImport($this, [['Item Name' => 'Coffee', 'Outlets' => 'All Outlets']]);
    ageExistingItems();

    $import = runImport($this, [['Item Name' => 'Coffee', 'Variant Name' => 'Small', 'Variant Price' => '3']], []);

    expect($import->failedRows)->toHaveCount(1)
        ->and(Item::withoutGlobalScopes()->first()->variants_enabled)->toBeFalse();
});

it('offers an update existing option in the import modal', function () {
    $components = ItemImporter::getOptionsFormComponents();

    expect($components)->toHaveCount(1)
        ->and($components[0]->getName())->toBe('updateExisting');
});

it('refreshes the import page while the import runs and stops once it finishes', function () {
    openCustomerPanel($this);

    $this->import->update(['processing_status' => 'processing', 'processed_rows' => 3, 'total_rows' => 10]);

    Livewire::actingAs($this->user)
        ->test(ViewImport::class, ['record' => $this->import->getKey()])
        ->assertSeeHtml('wire:poll.3s');

    $this->import->update(['processing_status' => 'completed', 'completed_at' => now()]);

    Livewire::actingAs($this->user)
        ->test(ViewImport::class, ['record' => $this->import->getKey()])
        ->assertDontSeeHtml('wire:poll');
});

it('sends the user to their newest import page after starting an import', function () {
    openCustomerPanel($this);
    Permission::create(['name' => 'web::manage_item', 'guard_name' => 'web']);
    $this->user->givePermissionTo('web::manage_item');
    $this->import->update(['processing_status' => 'completed', 'completed_at' => now()]);

    $page = Livewire::actingAs($this->user)
        ->test(ListItems::class)
        ->instance();

    $attributes = ['file_name' => 'items.csv', 'file_path' => 'imports/items.csv', 'importer' => ItemImporter::class, 'total_rows' => 1];
    $newest = Import::forceCreate($attributes + ['user_id' => $this->user->id]);
    Import::forceCreate($attributes + ['user_id' => User::forceCreate(['name' => 'Other', 'email' => 'o@example.test', 'password' => 'x'])->id]);

    $expected = ImportResource::getUrl('view', ['record' => $newest->id]);
    $latestImportUrl = new ReflectionMethod($page, 'latestImportUrl');

    $importAction = collect($page->getCachedHeaderActions())->first(fn ($action) => $action->getName() === 'import');

    expect($latestImportUrl->invoke($page))->toBe($expected)
        ->and((new ReflectionProperty($importAction, 'successRedirectUrl'))->getValue($importAction)())->toBe($expected);
});

it('keeps the open import page in step and shows the failed rows the moment the import finishes', function () {
    openCustomerPanel($this);

    $this->import->update(['processing_status' => 'processing', 'processed_rows' => 1, 'total_rows' => 3]);

    $page = Livewire::actingAs($this->user)
        ->test(ViewImport::class, ['record' => $this->import->getKey()])
        ->assertDontSee('Failed Rows')
        // What the browser polls: re-render the keyed wrapper that holds every section.
        ->assertSeeHtml('wire:poll.3s')
        ->assertSeeHtml('partiallyRenderSchemaComponent');

    $rows = [
        ['Item Name' => 'Good', 'Outlets' => 'All Outlets'],
        ['Item Name' => 'Broken', 'Outlets' => 'Nowhere'],
        ['Item Name' => 'Broken 2', 'Outlets' => 'Nowhere'],
    ];

    // Still running: the poll re-renders with the latest counters and keeps polling.
    $this->import->update(['processed_rows' => 2, 'successful_rows' => 1]);
    $page->call('partiallyRenderSchemaComponent', 'infolist.import-details');
    $running = $page->effects['partials']['schema-component::infolist.import-details'];

    expect($running)->toContain('wire:poll.3s')
        ->and($running)->not->toContain('Failed Rows');

    // The import finishes while the page is open; the next poll must reveal the failures.
    runImport($this, $rows);
    $this->import->update(['processing_status' => 'completed', 'completed_at' => now()]);
    auth()->setUser($this->user);

    $page->call('partiallyRenderSchemaComponent', 'infolist.import-details');
    $finished = $page->effects['partials']['schema-component::infolist.import-details'];

    expect($finished)->toContain('Failed Rows')
        ->and($finished)->toContain('Outlets not found: Nowhere.')
        ->and($finished)->toContain('Showing all 2 failed rows')
        ->and($finished)->not->toContain('wire:poll');
});
