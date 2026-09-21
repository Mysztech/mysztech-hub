<?php

use App\Enums\PermissionEnum;
use App\Enums\ReceiptStatusEnum;
use App\Enums\ReportStatusEnum;
use App\Enums\ReportTypeEnum;
use App\Filament\Customer\Resources\Customers\Exports\CustomerExporter;
use App\Filament\Customer\Resources\Customers\Pages\ListCustomers;
use App\Filament\Customer\Resources\Inventories\Exports\InventoryExporter;
use App\Filament\Customer\Resources\InventoryTransactions\Exports\InventoryTransactionExporter;
use App\Filament\Customer\Resources\Reports\Pages\ListReports;
use App\Filament\Customer\Resources\Reports\ReportResource;
use App\Filament\Exports\ReceiptExporter;
use App\Filament\Exports\SalesByCategoryExporter;
use App\Filament\Exports\SalesByItemExporter;
use App\Filament\Exports\SalesByOutletExporter;
use App\Filament\Exports\SalesByPaymentTypeExporter;
use App\Filament\Exports\SalesByStaffExporter;
use App\Filament\Exports\SalesByTaxExporter;
use App\Filament\Exports\SalesSummaryExporter;
use App\Filament\Exports\ShiftExporter;
use App\Jobs\GenerateDataExportReport;
use App\Models\Customer;
use App\Models\InventoryTransaction;
use App\Models\PaymentType;
use App\Models\Report;
use App\Models\User;
use App\Services\Reports\DataExportWriter;
use App\Services\Reports\ReportBuilder;
use App\Services\Reports\ReportRequestException;
use Filament\Actions\Exports\Models\Export;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use League\Csv\Reader as CsvReader;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/*
 * Drives a real export button (the Customers list) through to the stored files. They build a small
 * bare schema, so they only run on an empty SQLite database and never touch a real one.
 */

beforeEach(function () {
    if (DB::getDriverName() !== 'sqlite' || Schema::hasTable('customers')) {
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
    (require database_path('migrations/2026_09_21_100000_create_reports_table.php'))->up();
    (require database_path('migrations/2026_09_22_000000_add_data_export_columns_to_reports_table.php'))->up();

    Schema::create('staff', function ($table) {
        $table->string('id')->primary();
        $table->unsignedBigInteger('user_id')->nullable();
        $table->string('company_id')->nullable();
        $table->string('role_group_id')->nullable();
        $table->timestamps();
    });
    Schema::create('customers', function ($table) {
        $table->string('id')->primary();
        $table->string('company_id')->nullable();
        $table->string('name');
        $table->string('email')->nullable();
        $table->string('phone_no')->nullable();
        $table->string('address')->nullable();
        $table->string('postcode')->nullable();
        $table->unsignedBigInteger('world_city_id')->nullable();
        $table->unsignedBigInteger('world_division_id')->nullable();
        $table->unsignedBigInteger('world_country_id')->nullable();
        $table->text('note')->nullable();
        $table->timestamps();
    });
    foreach (['world_countries', 'world_divisions', 'world_cities'] as $world) {
        Schema::create($world, function ($table) {
            $table->id();
            $table->string('name')->nullable();
        });
    }

    $this->companyId = (string) Str::ulid();
    $this->otherCompanyId = (string) Str::ulid();

    $this->user = User::forceCreate(['name' => 'Exporter', 'email' => 'exporter@example.test', 'password' => 'x']);
    DB::table('staff')->insert(['id' => (string) Str::ulid(), 'user_id' => $this->user->id, 'company_id' => $this->companyId]);

    foreach (['Alice' => $this->companyId, 'Bob' => $this->companyId, 'Carol' => $this->companyId, 'Mallory' => $this->otherCompanyId] as $name => $company) {
        Customer::forceCreate([
            'company_id' => $company, 'name' => $name, 'email' => strtolower($name).'@example.test',
            'phone_no' => null, 'note' => "About {$name}",
        ]);
    }

    foreach ([PermissionEnum::AccessBackOffice()->value, PermissionEnum::ManageCustomer()->value] as $permission) {
        Permission::create(['name' => $permission, 'guard_name' => 'web']);
    }
    $this->user->givePermissionTo([PermissionEnum::AccessBackOffice()->value, PermissionEnum::ManageCustomer()->value]);

    Filament::setCurrentPanel(Filament::getPanel('customer'));

    Storage::fake('local');
    config(['filesystems.default' => 'local']);

    auth()->setUser($this->user);
});

afterEach(function () {
    auth()->forgetGuards();
    Schema::dropAllTables();
});

/**
 * The modal's column picker for the customers export: only these columns are switched on.
 *
 * @param  array<string, string>  $enabled  column => header
 * @return array<string, array<string, mixed>>
 */
function customerColumnPicker(array $enabled): array
{
    $picker = [];

    foreach (CustomerExporter::getVisibleColumns() as $column) {
        $picker[$column->getName()] = [
            'isEnabled' => array_key_exists($column->getName(), $enabled),
            'label' => $enabled[$column->getName()] ?? $column->getLabel(),
        ];
    }

    return ['columnMap' => $picker];
}

/**
 * Click Export on the customers page as the logged-in user and return the report it stored.
 *
 * @param  array<string, string>  $columns
 */
function clickCustomerExport(object $test, array $columns = ['name' => 'Customer name', 'email' => 'Email'], ?string $search = null): Report
{
    $page = Livewire::actingAs($test->user)->test(ListCustomers::class);

    if ($search !== null) {
        $page->searchTable($search);
    }

    $page->callAction('export', customerColumnPicker($columns))->assertHasNoActionErrors();

    return Report::withoutGlobalScopes()->latest('id')->firstOrFail();
}

/**
 * Run the queued job the way a worker does: with nobody logged in.
 */
function runExportJob(Report $report): Report
{
    $user = auth()->user();
    auth()->forgetGuards();

    (new GenerateDataExportReport($report->getKey()))->handle();

    auth()->setUser($user);

    return $report->fresh();
}

/**
 * @return array<int, array<int, string>>
 */
function csvRows(string $contents): array
{
    return array_map('array_values', iterator_to_array(CsvReader::createFromString(preg_replace('/^\xEF\xBB\xBF/', '', $contents))->getRecords(), false));
}

/**
 * @return array<int, array<int, string>>
 */
function xlsxRows(string $contents): array
{
    $file = tempnam(sys_get_temp_dir(), 'xlsx-test-');
    file_put_contents($file, $contents);

    $reader = new XlsxReader;
    $reader->open($file);
    $rows = [];

    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $rows[] = array_map('strval', $row->toArray());
        }
    }

    $reader->close();
    unlink($file);

    return $rows;
}

it('has exactly one report type for each exporter that a page offers', function () {
    $exporters = [
        SalesSummaryExporter::class, SalesByItemExporter::class, SalesByCategoryExporter::class, SalesByStaffExporter::class,
        SalesByOutletExporter::class, SalesByPaymentTypeExporter::class, SalesByTaxExporter::class, ReceiptExporter::class,
        ShiftExporter::class, CustomerExporter::class, InventoryExporter::class, InventoryTransactionExporter::class,
    ];

    $types = array_map(fn (string $exporter) => ReportTypeEnum::forExporter($exporter), $exporters);

    expect($types)->each->not->toBeNull()
        ->and(collect($types)->unique()->count())->toBe(count($exporters))
        ->and(collect(ReportTypeEnum::cases())->filter->isDataExport()->count())->toBe(count($exporters))
        ->and(ReportTypeEnum::ItemsExport->isDataExport())->toBeFalse();
});

it('lets every permission that can start an export reach the Reports page through the route guard', function () {
    foreach (ReportResource::exportPermissions() as $permission) {
        expect(config("permission-routes.permission_routes.{$permission}"))
            ->toContain('filament.customer.resources.reports.index');
    }
});

it('lets someone who can only manage customers open the Reports page their export lands on', function () {
    expect(ReportResource::canAccess())->toBeTrue();

    $this->user->revokePermissionTo(PermissionEnum::ManageCustomer()->value);
    $this->user->unsetRelation('permissions');
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    expect(ReportResource::canAccess())->toBeFalse();
});

it('stores the export as a report with the chosen columns instead of using Filament\'s export queue', function () {
    Queue::fake();

    $report = clickCustomerExport($this);

    Queue::assertPushed(GenerateDataExportReport::class, fn ($job) => $job->reportId === $report->getKey());

    expect($report->type)->toBe(ReportTypeEnum::Customers)
        ->and($report->status)->toBe(ReportStatusEnum::Generating)
        ->and($report->company_id)->toBe($this->companyId)
        ->and($report->user_id)->toBe($this->user->id)
        ->and($report->filters['column_map'])->toBe(['name' => 'Customer name', 'email' => 'Email'])
        ->and($report->filters['total_rows'])->toBe(3)
        ->and($report->payload)->not->toBeNull()
        ->and($report->filename)->toStartWith("customer-list-{$report->getKey()}-")->toEndWith('.xlsx')
        ->and(Schema::hasTable('exports'))->toBeFalse();
});

it('writes the XLSX and CSV as the user who asked, so only their company\'s rows are in them', function () {
    $report = runExportJob(clickCustomerExportQueued($this));

    expect($report->status)->toBe(ReportStatusEnum::Completed)
        ->and($report->total_rows)->toBe(3)
        ->and($report->error)->toBeNull()
        ->and($report->fileExists())->toBeTrue()
        ->and($report->csvExists())->toBeTrue()
        ->and($report->path)->toEndWith('.xlsx')
        ->and($report->csv_path)->toEndWith('.csv');

    $csv = Storage::disk('local')->get($report->csv_path);
    $xlsx = xlsxRows(Storage::disk('local')->get($report->path));

    expect($csv)->toStartWith("\xEF\xBB\xBF")
        ->and(csvRows($csv))->toBe([
            ['Customer name', 'Email'],
            ['Alice', 'alice@example.test'],
            ['Bob', 'bob@example.test'],
            ['Carol', 'carol@example.test'],
        ])
        ->and($xlsx)->toBe(csvRows($csv))
        ->and($csv)->not->toContain('Mallory');
});

/**
 * The customers export, clicked with the queue faked so the job has not run yet.
 */
function clickCustomerExportQueued(object $test, array $columns = ['name' => 'Customer name', 'email' => 'Email'], ?string $search = null): Report
{
    Queue::fake();

    return clickCustomerExport($test, $columns, $search);
}

it('keeps the table\'s search when the export is clicked', function () {
    $report = runExportJob(clickCustomerExportQueued($this, ['name' => 'Name'], search: 'Bob'));

    expect(csvRows(Storage::disk('local')->get($report->csv_path)))->toBe([['Name'], ['Bob']])
        ->and($report->filters['total_rows'])->toBe(1);
});

it('keeps the export logged out and the previous user logged in around the job', function () {
    $report = clickCustomerExportQueued($this);

    (new GenerateDataExportReport($report->getKey()))->handle();

    expect(auth()->user()->id)->toBe($this->user->id);
});

it('regenerates a report from the Reports page with the same columns and filters but current data', function () {
    $first = runExportJob(clickCustomerExportQueued($this, ['name' => 'Name'], search: 'Alice'));

    Customer::forceCreate(['company_id' => $this->companyId, 'name' => 'Alice Two', 'email' => 'alice.two@example.test']);
    Customer::forceCreate(['company_id' => $this->companyId, 'name' => 'Dana', 'email' => 'dana@example.test']);

    Queue::fake();

    Livewire::actingAs($this->user)
        ->test(ListReports::class)
        ->assertTableActionVisible('regenerate', $first)
        ->callTableAction('regenerate', $first);

    $second = Report::withoutGlobalScopes()->latest('id')->firstOrFail();

    expect($second->getKey())->not->toBe($first->getKey())
        ->and($second->payload)->toBe($first->payload)
        ->and($second->filters['column_map'])->toBe($first->filters['column_map']);

    $second = runExportJob($second);

    // The search ("Alice") is replayed, so the new Alice Two is in it and Dana, who does not match, is not.
    expect(collect(csvRows(Storage::disk('local')->get($second->csv_path)))->flatten()->all())
        ->toBe(['Name', 'Alice', 'Alice Two']);
});

it('lets the user download the XLSX and the CSV from the Reports page, and deleting removes both files', function () {
    $report = runExportJob(clickCustomerExportQueued($this));

    Livewire::actingAs($this->user)
        ->test(ListReports::class)
        ->assertSee('Customers')
        ->assertTableActionVisible('download', $report)
        ->assertTableActionVisible('downloadCsv', $report)
        ->callTableAction('downloadCsv', $report)
        ->assertFileDownloaded(pathinfo($report->filename, PATHINFO_FILENAME).'.csv')
        ->callTableAction('download', $report)
        ->assertFileDownloaded($report->filename);

    [$xlsxPath, $csvPath] = [$report->path, $report->csv_path];

    $report->delete();

    Storage::disk('local')->assertMissing($xlsxPath);
    Storage::disk('local')->assertMissing($csvPath);
});

it('marks the report failed when the stored query cannot be replayed', function () {
    $report = clickCustomerExportQueued($this);
    $report->update(['payload' => 'not a serialized query']);

    $job = new GenerateDataExportReport($report->getKey());

    try {
        $job->handle();
        $exception = null;
    } catch (Throwable $exception) {
    }

    expect($exception)->not->toBeNull();

    $job->failed($exception);

    expect($report->fresh()->status)->toBe(ReportStatusEnum::Failed)
        ->and($report->fresh()->error)->not->toBeEmpty()
        ->and(glob(sys_get_temp_dir().DIRECTORY_SEPARATOR.'report-*'))->toBeEmpty();
});

it('formats the payment type export like the old hand-written CSV did', function () {
    $columns = collect(SalesByPaymentTypeExporter::getColumns())
        ->mapWithKeys(fn ($column) => [$column->getName() => $column->getLabel()])
        ->all();

    $row = (new SalesByPaymentTypeExporter(new Export, $columns, []))(
        (new PaymentType)->forceFill([
            'name' => 'Cash', 'payment_transactions' => 3, 'payment_amount' => 12.5,
            'refund_transactions' => 0, 'refund_amount' => 0, 'net_amount' => 10.499,
        ])
    );

    expect(array_values($columns))->toBe([
        'Payment type', 'Payment transactions', 'Payment amount', 'Refund transactions', 'Refund amount', 'Net amount',
    ])->and($row)->toBe(['Cash', '3', '12.50', '0', '0.00', '10.50']);
});

it('names the file like Filament named its own exports', function () {
    $report = clickCustomerExportQueued($this);

    expect(DataExportWriter::baseFileName($report))->toStartWith("customer-list-{$report->getKey()}-");
});

it('offers only the report types the user has the permission for', function () {
    $types = fn () => array_map(fn (ReportTypeEnum $type) => $type->value, ReportBuilder::availableTypes($this->user->fresh()));

    expect($types())->toBe(['customers']);

    Permission::create(['name' => PermissionEnum::ViewSalesReport()->value, 'guard_name' => 'web']);
    $this->user->givePermissionTo(PermissionEnum::ViewSalesReport()->value);

    expect($types())->toContain('customers', 'sales_by_outlet', 'receipts', 'shifts')
        ->and($types())->not->toContain('inventory', 'items_export');
});

it('creates a report from the Create New Report form and replays it in the job', function () {
    Queue::fake();

    Livewire::actingAs($this->user)
        ->test(ListReports::class)
        ->assertActionVisible('createReport')
        ->callAction('createReport', ['type' => 'customers'])
        ->assertHasNoActionErrors()
        ->assertNotified('Report is being generated');

    $report = Report::withoutGlobalScopes()->sole();

    expect($report->type)->toBe(ReportTypeEnum::Customers)
        ->and($report->status)->toBe(ReportStatusEnum::Generating)
        ->and($report->filters['total_rows'])->toBe(3)
        ->and(array_keys($report->filters['column_map']))->toContain('name', 'email', 'created_at');

    $report = runExportJob($report);

    expect(collect(csvRows(Storage::disk('local')->get($report->csv_path)))->pluck(0)->all())
        ->toBe(['Name', 'Alice', 'Bob', 'Carol']);
});

it('refuses a report with nothing in it and keeps the form open', function () {
    Queue::fake();
    Customer::query()->delete();

    Livewire::actingAs($this->user)
        ->test(ListReports::class)
        ->callAction('createReport', ['type' => 'customers'])
        ->assertNotified('Cannot create this report')
        ->assertActionHalted('createReport');

    expect(Report::withoutGlobalScopes()->count())->toBe(0);
    Queue::assertNothingPushed();
});

it('will not create a report the user has no permission for, even if asked directly', function () {
    expect(fn () => ReportBuilder::create(ReportTypeEnum::Inventory, $this->user, []))
        ->toThrow(ReportRequestException::class, 'permission');
});

it('turns the chosen sales filters into the same query the page builds and writes what it finds', function () {
    Permission::create(['name' => PermissionEnum::ViewSalesReport()->value, 'guard_name' => 'web']);
    $this->user->givePermissionTo(PermissionEnum::ViewSalesReport()->value);

    Schema::create('outlets', function ($table) {
        $table->string('id')->primary();
        $table->string('company_id')->nullable();
        $table->string('name');
        $table->timestamps();
    });
    // Only read to fill the form's staff, order option and POS device choices.
    Schema::create('outlet_staff', function ($table) {
        $table->string('staff_id');
        $table->string('outlet_id');
        $table->timestamps();
    });
    foreach (['order_options', 'pos_devices'] as $choices) {
        Schema::create($choices, function ($table) {
            $table->string('id')->primary();
            $table->string('outlet_id')->nullable();
            $table->string('name')->nullable();
            $table->timestamps();
        });
    }
    Schema::create('receipts', function ($table) {
        $table->string('id')->primary();
        $table->string('outlet_id')->nullable();
        $table->unsignedTinyInteger('receipt_status');
        $table->decimal('gross_sale', 20, 2)->default(0);
        $table->decimal('payable_amount', 20, 2)->default(0);
        $table->decimal('total_discount', 20, 2)->default(0);
        $table->decimal('net_sale', 20, 2)->default(0);
        $table->decimal('total_taxes', 20, 2)->nullable();
        $table->string('staff_id')->nullable();
        $table->string('order_option_id')->nullable();
        $table->string('pos_device_id')->nullable();
        $table->string('customer_id')->nullable();
        $table->timestamps();
    });

    DB::table('outlets')->insert([
        ['id' => 'outlet-a', 'company_id' => $this->companyId, 'name' => 'Outlet A', 'created_at' => now(), 'updated_at' => now()],
        ['id' => 'outlet-b', 'company_id' => $this->companyId, 'name' => 'Outlet B', 'created_at' => now(), 'updated_at' => now()],
    ]);

    // The receipt scopes only show a user receipts of their company's staff, in outlets they work in.
    $staffId = DB::table('staff')->value('id');
    DB::table('outlet_staff')->insert([
        ['staff_id' => $staffId, 'outlet_id' => 'outlet-a'],
        ['staff_id' => $staffId, 'outlet_id' => 'outlet-b'],
    ]);

    $normal = ReceiptStatusEnum::Normal()->value;
    $receipt = fn (string $id, string $outlet, string $at, float $gross): array => [
        'id' => $id, 'outlet_id' => $outlet, 'staff_id' => $staffId, 'receipt_status' => $normal, 'gross_sale' => $gross, 'payable_amount' => $gross,
        'total_discount' => 0, 'net_sale' => $gross, 'total_taxes' => 0, 'created_at' => $at, 'updated_at' => $at,
    ];

    DB::table('receipts')->insert([
        $receipt('a-in', 'outlet-a', '2026-01-15 10:00:00', 120),
        $receipt('a-out', 'outlet-a', '2026-01-14 10:00:00', 999),
        $receipt('b-in', 'outlet-b', '2026-01-15 10:00:00', 200),
    ]);

    Queue::fake();

    Livewire::actingAs($this->user)
        ->test(ListReports::class)
        ->callAction('createReport', [
            'type' => 'sales_by_outlet',
            'filters' => ['sales_by_outlet' => ['filterPeriod' => '15/01/2026 - 15/01/2026', 'filterOutlet' => ['outlet-a']]],
        ])
        ->assertHasNoActionErrors();

    $report = Report::withoutGlobalScopes()->sole();

    expect($report->type)->toBe(ReportTypeEnum::SalesByOutlet)
        ->and($report->filters['options']['filterData']['filterOutlet'])->toBe(['outlet-a'])
        ->and($report->filters['total_rows'])->toBe(1);

    $rows = csvRows(Storage::disk('local')->get(runExportJob($report)->csv_path));

    expect($rows)->toHaveCount(2)
        ->and($rows[0])->toContain('Outlet', 'Gross Sales')
        ->and($rows[1][0])->toBe('Outlet A')
        ->and((float) $rows[1][1])->toBe(120.0);
});

it('applies the inventory history filters to its query', function () {
    $query = InventoryTransactionExporter::queryForFilters(InventoryTransaction::withoutGlobalScopes(), [
        'type' => 'in', 'outlet_ids' => ['o1', 'o2'], 'performed_from' => '2026-01-01', 'performed_until' => '2026-01-31',
    ]);

    expect($query->toSql())->toContain('"type" = ?', '"outlet_id" in (?, ?)', 'order by "performed_at" desc')
        ->and($query->getBindings())->toBe(['in', 'o1', 'o2', '2026-01-01', '2026-01-31']);

    $unfiltered = InventoryTransactionExporter::queryForFilters(InventoryTransaction::withoutGlobalScopes(), []);

    expect($unfiltered->toSql())->not->toContain('where');
});
