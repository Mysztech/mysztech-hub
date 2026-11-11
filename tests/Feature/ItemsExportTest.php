<?php

use App\Enums\PermissionEnum;
use App\Enums\ReportStatusEnum;
use App\Enums\ReportTypeEnum;
use App\Filament\Customer\Resources\Items\Pages\ListItems;
use App\Filament\Customer\Resources\Reports\Pages\ListReports;
use App\Filament\Customer\Resources\Reports\ReportResource;
use App\Filament\Imports\ItemImporter;
use App\Http\Middleware\CheckRouteAccess;
use App\Jobs\GenerateItemsExportReport;
use App\Models\Category;
use App\Models\Item;
use App\Models\Report;
use App\Models\RoleGroup;
use App\Models\User;
use App\Services\DataChangeEventService;
use App\Services\Reports\ItemsExport;
use Filament\Actions\Imports\Jobs\ImportCsv;
use Filament\Actions\Imports\Models\Import;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use League\Csv\Reader;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Symfony\Component\HttpFoundation\Response;

/*
 * These build a small bare schema, so they only run on an empty SQLite database and never touch
 * a real one. See ItemImporterRowTest for the same setup.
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
    (require database_path('migrations/2026_09_21_100000_create_reports_table.php'))->up();

    Schema::create('staff', function ($table) {
        $table->string('id')->primary();
        $table->unsignedBigInteger('user_id')->nullable();
        $table->string('company_id')->nullable();
        $table->string('role_group_id')->nullable();
        $table->timestamps();
    });
    Schema::create('role_groups', function ($table) {
        $table->string('id')->primary();
        $table->string('company_id')->nullable();
        $table->string('name')->nullable();
        $table->json('roles')->nullable();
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
    Schema::create('modifiers', function ($table) {
        $table->string('id')->primary();
        $table->string('name');
        $table->timestamps();
    });
    Schema::create('modifier_outlet', function ($table) {
        $table->string('id')->nullable();
        $table->string('modifier_id');
        $table->string('outlet_id');
        $table->timestamps();
    });
    // Only read by the Create item form, which Filament builds when the items page runs an action.
    Schema::create('variants', function ($table) {
        $table->string('id')->primary();
        $table->string('name')->nullable();
        $table->timestamps();
    });
    Schema::create('outlet_variant', function ($table) {
        $table->string('id')->nullable();
        $table->string('variant_id');
        $table->string('outlet_id');
        $table->timestamps();
    });
    Schema::create('item_modifier', function ($table) {
        $table->string('id')->nullable();
        $table->string('item_id');
        $table->string('modifier_id');
        $table->integer('required_num')->nullable();
        $table->timestamps();
    });

    $this->companyId = (string) Str::ulid();
    $this->mainOutlet = (string) Str::ulid();
    $this->branchOutlet = (string) Str::ulid();
    $this->staffId = (string) Str::ulid();

    $this->user = User::forceCreate(['name' => 'Exporter', 'email' => 'exporter@example.test', 'password' => 'x']);

    DB::table('staff')->insert(['id' => $this->staffId, 'user_id' => $this->user->id, 'company_id' => $this->companyId]);
    DB::table('outlets')->insert([
        ['id' => $this->mainOutlet, 'company_id' => $this->companyId, 'name' => 'Main Outlet'],
        ['id' => $this->branchOutlet, 'company_id' => $this->companyId, 'name' => 'Branch 1'],
    ]);
    DB::table('outlet_staff')->insert([
        ['staff_id' => $this->staffId, 'outlet_id' => $this->mainOutlet],
        ['staff_id' => $this->staffId, 'outlet_id' => $this->branchOutlet],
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

    auth()->setUser($this->user);

    itemsExportFixture($this);
});

afterEach(function () {
    auth()->forgetGuards();
    Schema::dropAllTables();
});

/**
 * Burger: a plain item in every outlet with a tax and a modifier.
 * Coffee: an item with two variants, in the main outlet only.
 */
function itemsExportFixture(object $test): void
{
    DataChangeEventService::withoutSync(function () use ($test): void {
        $food = Category::forceCreate(['company_id' => $test->companyId, 'name' => 'Food', 'color' => '#000000']);
        $drinks = Category::forceCreate(['company_id' => $test->companyId, 'name' => 'Drinks', 'color' => '#000000']);
        $test->foodId = $food->getKey();

        $taxId = (string) Str::ulid();
        DB::table('taxes')->insert(['id' => $taxId, 'name' => 'Service Charge (6%)']);
        DB::table('outlet_tax')->insert([
            ['tax_id' => $taxId, 'outlet_id' => $test->mainOutlet],
            ['tax_id' => $taxId, 'outlet_id' => $test->branchOutlet],
        ]);

        $modifierId = (string) Str::ulid();
        DB::table('modifiers')->insert(['id' => $modifierId, 'name' => 'Extra Cheese']);
        DB::table('modifier_outlet')->insert([
            ['modifier_id' => $modifierId, 'outlet_id' => $test->mainOutlet],
            ['modifier_id' => $modifierId, 'outlet_id' => $test->branchOutlet],
        ]);

        $burger = Item::forceCreate([
            'name' => 'Burger', 'category_id' => $food->getKey(), 'sku' => 'FOOD-1', 'barcode' => '9550001112223',
            'price' => 12.5, 'cost' => 6, 'sold_by' => 1, 'description' => 'Classic, "beef" burger',
            'variants_enabled' => false, 'tracking_enabled' => false,
        ]);
        DB::table('item_outlet')->insert([
            ['item_id' => $burger->getKey(), 'outlet_id' => $test->mainOutlet],
            ['item_id' => $burger->getKey(), 'outlet_id' => $test->branchOutlet],
        ]);
        DB::table('item_tax')->insert(['item_id' => $burger->getKey(), 'tax_id' => $taxId]);
        DB::table('item_modifier')->insert(['item_id' => $burger->getKey(), 'modifier_id' => $modifierId, 'required_num' => 1]);

        $coffee = Item::forceCreate([
            'name' => 'Coffee', 'category_id' => $drinks->getKey(), 'sold_by' => 1, 'variants_enabled' => true,
            'variant_option_json' => [
                ['id' => (string) Str::ulid(), 'name' => 'Small', 'price' => 3, 'cost' => 1.2, 'sku' => 'COF-S', 'barcode' => '', 'inventory_id' => null],
                ['id' => (string) Str::ulid(), 'name' => 'Large', 'price' => 5, 'cost' => 2, 'sku' => 'COF-L', 'barcode' => '500', 'inventory_id' => null],
            ],
        ]);
        DB::table('item_outlet')->insert(['item_id' => $coffee->getKey(), 'outlet_id' => $test->mainOutlet]);
    });
}

/**
 * Generate the export for the fixture user and read it back the way a spreadsheet would.
 *
 * @param  array<string, mixed>  $filters
 * @return array{csv: string, rows: array<int, array<string, string>>}
 */
function exportedItems(object $test, array $filters = []): array
{
    $stream = fopen('php://memory', 'w+');
    (new ItemsExport($test->companyId, $test->user->id, $filters))->write($stream);
    rewind($stream);
    $csv = stream_get_contents($stream);
    fclose($stream);

    $reader = Reader::createFromString(preg_replace('/^\xEF\xBB\xBF/', '', $csv));
    $reader->setHeaderOffset(0);

    return ['csv' => $csv, 'rows' => iterator_to_array($reader->getRecords(), false)];
}

/**
 * Upload exported rows through Filament's real chunk job, mapping columns by the exported headers.
 *
 * @param  array<int, array<string, string>>  $rows
 */
function reimportItems(object $test, array $rows): Import
{
    $test->import->update(['total_rows' => count($rows)]);

    (new ImportCsv($test->import, $rows, ItemsExport::columns(), ['updateExisting' => true]))->handle();

    return $test->import->fresh();
}

/**
 * @return array<int, array<string, mixed>>
 */
function itemsSnapshot(): array
{
    return Item::withoutGlobalScopes()->orderBy('name')->get()->map(fn (Item $item): array => [
        'name' => $item->name,
        'category' => $item->category()->withoutGlobalScopes()->value('name'),
        'sku' => $item->sku,
        'barcode' => $item->barcode,
        'price' => $item->price === null ? null : (float) $item->price,
        'cost' => $item->cost === null ? null : (float) $item->cost,
        'sold_by' => $item->sold_by,
        'description' => $item->description,
        'tracking' => $item->tracking_enabled,
        'variants' => $item->variant_option_json,
        'outlets' => $item->outlets()->withoutGlobalScopes()->pluck('outlets.id')->sort()->values()->all(),
        'taxes' => $item->taxes()->withoutGlobalScopes()->pluck('taxes.name')->sort()->values()->all(),
        'modifiers' => $item->modifiers()->withoutGlobalScopes()->get()
            ->map(fn ($modifier): array => [$modifier->name, $modifier->pivot->required_num])->all(),
    ])->all();
}

function itemsExportOpenReportsPanel(object $test): void
{
    foreach (['web::access_back_office', 'web::manage_item'] as $permission) {
        Permission::create(['name' => $permission, 'guard_name' => 'web']);
    }

    $test->user->givePermissionTo(['web::access_back_office', 'web::manage_item']);

    Filament::setCurrentPanel(Filament::getPanel('customer'));
}

it('writes the same headers, in the same order, as the shipped import template', function () {
    // The template starts with a byte order mark, which must go before the first quote is read.
    $firstLine = ltrim((string) fgets(fopen(public_path('templates/items_import_template.csv'), 'r')), "\xEF\xBB\xBF");
    $template = str_getcsv(trim($firstLine), ',', '"', '');

    expect(array_values(ItemsExport::columns()))->toBe($template);
});

it('writes one row per plain item and one row per variant, with the item columns repeated', function () {
    $export = exportedItems($this);

    expect($export['csv'])->toStartWith("\xEF\xBB\xBF")
        ->and($export['rows'])->toHaveCount(3);

    [$burger, $small, $large] = $export['rows'];

    expect($burger)->toMatchArray([
        'Item Name' => 'Burger', 'Category' => 'Food', 'Barcode' => '9550001112223', 'SKU' => 'FOOD-1',
        'Selling Price' => '12.50', 'Cost Price' => '6.00', 'Sold By' => '1', 'Description' => 'Classic, "beef" burger',
        'Variant Name' => '', 'Outlets' => 'All Outlets', 'Taxes' => 'Service Charge (6%)',
        'Modifiers' => 'Extra Cheese', 'Required Modifier Num' => '1', 'Enable Inventory' => '0',
    ]);

    expect($small)->toMatchArray([
        'Item Name' => 'Coffee', 'Category' => 'Drinks', 'Selling Price' => '', 'Cost Price' => '',
        'Variant Name' => 'Small', 'Variant Price' => '3.00', 'Variant Cost' => '1.20', 'Variant SKU' => 'COF-S',
        'Variant Barcode' => '', 'Outlets' => 'Main Outlet', 'Enable Inventory' => '0',
    ])->and($large)->toMatchArray([
        'Item Name' => 'Coffee', 'Variant Name' => 'Large', 'Variant Price' => '5.00', 'Variant Barcode' => '500',
        'Outlets' => 'Main Outlet',
    ]);
});

it('writes 1 in Enable Inventory for an item with tracking on', function () {
    $export = new ItemsExport($this->companyId, $this->user->id);

    $tracked = $export->rowsFor(new Item(['name' => 'Tracked', 'tracking_enabled' => true]));
    $untracked = $export->rowsFor(new Item(['name' => 'Untracked', 'tracking_enabled' => false]));

    expect($tracked[0]['enable_inventory'])->toBe('1')
        ->and($untracked[0]['enable_inventory'])->toBe('0');
});

it('leaves the required modifier count empty when an item\'s modifiers do not share one', function () {
    $burger = Item::withoutGlobalScopes()->firstWhere('name', 'Burger');
    $secondId = (string) Str::ulid();
    DB::table('modifiers')->insert(['id' => $secondId, 'name' => 'Bacon']);
    DB::table('item_modifier')->insert(['item_id' => $burger->getKey(), 'modifier_id' => $secondId, 'required_num' => 2]);

    $row = exportedItems($this)['rows'][0];

    expect($row['Modifiers'])->toBe('Bacon | Extra Cheese')
        ->and($row['Required Modifier Num'])->toBe('');
});

it('only exports the items and outlets the user works in', function () {
    DB::table('outlet_staff')->where('outlet_id', $this->branchOutlet)->delete();

    $rows = exportedItems($this)['rows'];

    // Burger is also in the branch outlet, which this user cannot see: it is left out of the row, not listed as "All Outlets".
    expect(collect($rows)->pluck('Item Name')->unique()->all())->toBe(['Burger', 'Coffee'])
        ->and($rows[0]['Outlets'])->toBe('Main Outlet');

    DB::table('item_outlet')->where('item_id', Item::withoutGlobalScopes()->firstWhere('name', 'Coffee')->getKey())->delete();
    DB::table('item_outlet')->insert([
        'item_id' => Item::withoutGlobalScopes()->firstWhere('name', 'Coffee')->getKey(), 'outlet_id' => $this->branchOutlet,
    ]);

    expect(collect(exportedItems($this)['rows'])->pluck('Item Name')->unique()->all())->toBe(['Burger']);
});

it('narrows the export to the chosen categories and outlets', function () {
    expect(collect(exportedItems($this, ['category_ids' => [$this->foodId]])['rows'])->pluck('Item Name')->unique()->all())
        ->toBe(['Burger'])
        ->and(collect(exportedItems($this, ['outlet_ids' => [$this->branchOutlet]])['rows'])->pluck('Item Name')->unique()->all())
        ->toBe(['Burger']);
});

it('can be uploaded again unchanged without altering any item', function () {
    $before = itemsSnapshot();
    Item::withoutGlobalScopes()->update(['created_at' => now()->subDay()]);

    $import = reimportItems($this, exportedItems($this)['rows']);

    expect($import->failedRows->pluck('validation_error')->all())->toBe([])
        ->and($import->successful_rows)->toBe(3)
        ->and(itemsSnapshot())->toEqual($before);
});

it('updates items in bulk when edited values are uploaded again', function () {
    Item::withoutGlobalScopes()->update(['created_at' => now()->subDay()]);

    $rows = exportedItems($this)['rows'];
    $rows[0]['Selling Price'] = '15.00';
    $rows[0]['Category'] = 'Mains';
    $rows[1]['Variant Price'] = '3.50';
    $rows[2]['Variant Name'] = 'Large';
    $rows[2]['Variant Cost'] = '2.50';

    $import = reimportItems($this, $rows);

    $burger = Item::withoutGlobalScopes()->firstWhere('name', 'Burger');
    $variants = Item::withoutGlobalScopes()->firstWhere('name', 'Coffee')->variant_option_json;

    expect($import->failedRows->pluck('validation_error')->all())->toBe([])
        ->and(Item::withoutGlobalScopes()->count())->toBe(2)
        ->and((float) $burger->price)->toBe(15.0)
        ->and($burger->category()->withoutGlobalScopes()->value('name'))->toBe('Mains')
        ->and($variants)->toHaveCount(2)
        ->and($variants[0]['price'])->toEqual(3.5)
        ->and($variants[1]['cost'])->toEqual(2.5);
});

it('stores the generated file on the disk and completes the report', function () {
    Storage::fake('local');
    config(['filesystems.default' => 'local']);
    Queue::fake();

    $report = ItemsExport::request($this->user, ['category_ids' => [], 'outlet_ids' => []]);

    Queue::assertPushed(GenerateItemsExportReport::class, fn ($job) => $job->reportId === $report->getKey());
    expect($report->status)->toBe(ReportStatusEnum::Generating)
        ->and($report->type)->toBe(ReportTypeEnum::ItemsExport)
        ->and($report->company_id)->toBe($this->companyId);

    (new GenerateItemsExportReport($report->getKey()))->handle();

    $report = $report->fresh();

    expect($report->status)->toBe(ReportStatusEnum::Completed)
        ->and($report->total_rows)->toBe(3)
        ->and($report->disk)->toBe('local')
        ->and($report->path)->toStartWith("reports/{$this->companyId}/")
        ->and($report->completed_at)->not->toBeNull()
        ->and($report->fileExists())->toBeTrue()
        ->and(Storage::disk('local')->get($report->path))->toContain('Item Name', 'Burger', 'Coffee');

    $report->delete();

    Storage::disk('local')->assertMissing($report->path);
});

it('marks the report failed with the reason when generating throws', function () {
    Queue::fake();
    $report = ItemsExport::request($this->user);

    (new GenerateItemsExportReport($report->getKey()))->failed(new RuntimeException('bucket unreachable'));

    $report = $report->fresh();

    expect($report->status)->toBe(ReportStatusEnum::Failed)
        ->and($report->error)->toBe('bucket unreachable')
        ->and($report->hasFile())->toBeFalse();
});

it('treats a report that has been generating for too long as failed', function () {
    Queue::fake();
    $report = ItemsExport::request($this->user);

    expect(Report::hasActive($this->user->id, ReportTypeEnum::ItemsExport))->toBeTrue()
        ->and($report->displayStatus())->toBe(ReportStatusEnum::Generating);

    $report->forceFill(['created_at' => now()->subMinutes(Report::STALE_AFTER_MINUTES + 1)])->save();

    expect(Report::hasActive($this->user->id, ReportTypeEnum::ItemsExport))->toBeFalse()
        ->and($report->fresh()->displayStatus())->toBe(ReportStatusEnum::Failed);
});

it('lists only the user\'s own reports and lets them download a finished one', function () {
    itemsExportOpenReportsPanel($this);
    Storage::fake('local');
    config(['filesystems.default' => 'local']);
    Queue::fake();

    $report = ItemsExport::request($this->user);
    (new GenerateItemsExportReport($report->getKey()))->handle();
    $report = $report->fresh();

    $other = User::forceCreate(['name' => 'Other', 'email' => 'other@example.test', 'password' => 'x']);
    DB::table('staff')->insert(['id' => (string) Str::ulid(), 'user_id' => $other->id, 'company_id' => $this->companyId]);
    $foreign = Report::forceCreate([
        'company_id' => $this->companyId, 'user_id' => $other->id, 'type' => ReportTypeEnum::ItemsExport,
        'status' => ReportStatusEnum::Completed, 'filename' => 'theirs.csv', 'disk' => 'local', 'path' => 'reports/theirs.csv',
    ]);
    $failed = Report::forceCreate([
        'company_id' => $this->companyId, 'user_id' => $this->user->id, 'type' => ReportTypeEnum::ItemsExport,
        'status' => ReportStatusEnum::Failed, 'filename' => 'broken.csv',
    ]);

    Livewire::actingAs($this->user)
        ->test(ListReports::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$report, $failed])
        ->assertCanNotSeeTableRecords([$foreign])
        ->assertTableActionVisible('download', $report)
        ->assertTableActionHidden('download', $failed)
        ->callTableAction('download', $report)
        ->assertFileDownloaded($report->filename);
});

it('does not offer reports to someone who may not manage items', function () {
    Filament::setCurrentPanel(Filament::getPanel('customer'));

    expect(ReportResource::canAccess())->toBeFalse();
});

it('creates an items export from the Create New Report form, and refuses a second one while it is still generating', function () {
    itemsExportOpenReportsPanel($this);
    Queue::fake();

    Livewire::actingAs($this->user)
        ->test(ListReports::class)
        ->assertActionVisible('createReport')
        ->callAction('createReport', [
            'type' => 'items_export',
            'filters' => ['items_export' => ['category_ids' => [$this->foodId], 'outlet_ids' => []]],
        ])
        ->assertHasNoActionErrors()
        ->assertNotified('Report is being generated');

    $report = Report::withoutGlobalScopes()->sole();

    expect($report->type)->toBe(ReportTypeEnum::ItemsExport)
        ->and($report->status)->toBe(ReportStatusEnum::Generating)
        ->and($report->filters['category_ids'])->toBe([$this->foodId]);

    Livewire::actingAs($this->user)
        ->test(ListReports::class)
        ->callAction('createReport', ['type' => 'items_export'])
        ->assertNotified('Cannot create this report');

    expect(Report::withoutGlobalScopes()->count())->toBe(1);
    Queue::assertPushed(GenerateItemsExportReport::class, 1);
});

it('no longer offers an export on the items page, which points to Reports for editing existing items', function () {
    itemsExportOpenReportsPanel($this);

    Livewire::actingAs($this->user)
        ->test(ListItems::class)
        ->assertActionDoesNotExist('exportItems')
        ->assertActionExists('import');
});

/**
 * Send a request for the Reports page through the customer panel's route guard as a user whose
 * role group holds exactly the given permissions.
 *
 * @param  array<int, string>  $permissions
 */
function reportsRouteGuardResponse(object $test, array $permissions, string $routeName = 'filament.customer.resources.reports.index'): Response
{
    $roleGroup = RoleGroup::withoutGlobalScopes()->forceCreate([
        'id' => (string) Str::ulid(), 'company_id' => $test->companyId, 'name' => 'Role', 'roles' => $permissions,
    ]);
    DB::table('staff')->where('id', $test->staffId)->update(['role_group_id' => $roleGroup->id]);
    $test->user->unsetRelation('staff');

    $request = Request::create('/reports');
    $request->setRouteResolver(fn () => (new Route('GET', '/reports', []))->name($routeName));

    return (new CheckRouteAccess)->handle($request, fn () => response('reports page'));
}

it('lets a role that can manage items open the Reports page instead of sending it to the dashboard', function () {
    $response = reportsRouteGuardResponse($this, [PermissionEnum::AccessBackOffice()->value, PermissionEnum::ManageItem()->value]);

    expect($response->isRedirection())->toBeFalse()
        ->and($response->getContent())->toBe('reports page')
        ->and(config('permission-routes.permission_routes.'.PermissionEnum::ManageItem()->value))
        ->toContain('filament.customer.resources.reports.index');
});

it('lets a role that can manage items open Unit & Packaging instead of sending it to the dashboard', function () {
    $response = reportsRouteGuardResponse(
        $this,
        [PermissionEnum::AccessBackOffice()->value, PermissionEnum::ManageItem()->value],
        'filament.customer.resources.combo-sets.index',
    );

    expect($response->isRedirection())->toBeFalse()
        ->and($response->getContent())->toBe('reports page')
        ->and(config('permission-routes.permission_routes.'.PermissionEnum::ManageItem()->value))
        ->toContain('filament.customer.resources.combo-sets.index');
});

it('still keeps a role that cannot start any export out of the Reports page', function () {
    $response = reportsRouteGuardResponse($this, [PermissionEnum::AccessBackOffice()->value, PermissionEnum::ManageEmployee()->value]);

    expect($response->isRedirection())->toBeTrue();
});
