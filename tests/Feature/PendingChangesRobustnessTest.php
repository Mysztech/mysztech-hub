<?php

use App\Enums\TransactionTypeEnum;
use App\Http\Requests\v1\PendingChangeSyncRequest;
use App\Models\InventoryOutlet;
use App\Models\InventoryTransaction;
use App\Providers\DataSyncServiceProvider;
use App\Services\PendingChangesService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

afterEach(function () {
    Schema::dropIfExists('inventory_transactions');
    Schema::dropIfExists('outlets');
    Schema::dropIfExists('inventory_outlet');
});

function createInventoryTransactionsTable(): void
{
    Schema::dropIfExists('inventory_transactions');
    Schema::dropIfExists('outlets');

    // The global data-sync listener resolves the company through the outlet, so the table must exist
    Schema::create('outlets', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('company_id')->nullable();
        $table->timestamps();
    });

    Schema::create('inventory_transactions', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('inventory_id')->nullable();
        $table->string('company_id')->nullable();
        $table->string('outlet_id')->nullable();
        $table->string('type');
        $table->string('reason')->nullable();
        $table->decimal('quantity', 16, 3)->default(0);
        $table->decimal('counted_quantity', 16, 3)->nullable();
        $table->decimal('difference_quantity', 16, 3)->nullable();
        $table->decimal('unit_cost', 16, 4)->nullable();
        $table->decimal('total_cost', 16, 4)->nullable();
        $table->string('supplier_id')->nullable();
        $table->string('performed_by_id')->nullable();
        $table->timestamp('performed_at')->nullable();
        $table->text('notes')->nullable();
        $table->decimal('stock_after', 16, 3)->nullable();
        $table->string('name')->nullable();
        $table->timestamps();
    });
}

function transactionWithoutInventory(): InventoryTransaction
{
    return InventoryTransaction::create([
        'inventory_id' => null,
        'outlet_id' => 'outlet-1',
        'type' => TransactionTypeEnum::Out()->value,
        'counted_quantity' => 1,
        'difference_quantity' => -1,
        'stock_after' => 5,
        'name' => 'Orphaned stock movement',
    ]);
}

test('creating an inventory transaction whose inventory is gone does not crash', function () {
    createInventoryTransactionsTable();

    $transaction = transactionWithoutInventory();

    expect($transaction->exists)->toBeTrue();
});

test('updating stock_after on an inventory transaction whose inventory is gone does not crash', function () {
    createInventoryTransactionsTable();

    $transaction = transactionWithoutInventory();
    $transaction->update(['stock_after' => 9]);

    expect((float) $transaction->fresh()->stock_after)->toBe(9.0);
});

test('a malformed transaction type does not crash its derived quantity accessors', function () {
    createInventoryTransactionsTable();

    DB::table('inventory_transactions')->insert([
        'id' => 'malformed-type',
        'type' => '',
        'counted_quantity' => 3,
        'difference_quantity' => -3,
    ]);

    $transaction = InventoryTransaction::withoutGlobalScopes()->findOrFail('malformed-type');

    expect($transaction->additions)->toBeNull()
        ->and($transaction->deductions)->toBeNull();
});

test('a PHP error in one change does not abort the rest of the batch', function () {
    $service = new class extends PendingChangesService
    {
        protected function handleCreate($modelClass, $data, $modelId = null)
        {
            if ($modelId === 'bad') {
                $missing = null;

                return $missing->outlets();
            }

            return true;
        }
    };

    $change = fn (string $id) => [
        'id' => $id,
        'model_name' => 'App\\Models\\Tax',
        'model_id' => $id,
        'operation' => 'created',
        'data' => '{}',
    ];

    $request = Mockery::mock(PendingChangeSyncRequest::class);
    $request->shouldReceive('validated')->andReturn([
        'changes' => [$change('bad'), $change('good')],
    ]);

    $response = $service->processPendingChanges($request);
    $payload = $response->getData(true);

    expect($response->getStatusCode())->toBe(206)
        ->and(collect($payload['data']['processed'])->pluck('id')->all())->toBe(['good'])
        ->and(collect($payload['data']['errors'])->pluck('id')->all())->toBe(['bad'])
        ->and($payload['data']['errors'][0]['error'])->toContain('outlets() on null');
});

test('a create that loses a race on the primary key is applied over the row that won', function () {
    Schema::dropIfExists('racy_creates');
    Schema::create('racy_creates', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->integer('sort')->default(0);
        $table->timestamps();
    });

    // Another request commits the same create between our lookup and our insert
    DB::table('racy_creates')->insert(['id' => 'row-1', 'sort' => 1]);

    $modelClass = get_class(new class extends Model
    {
        protected $table = 'racy_creates';

        protected $guarded = [];

        public $incrementing = false;

        protected $keyType = 'string';

        public static int $lookups = 0;

        public static function findExistingForCreate($data, $modelId = null)
        {
            // The first lookup runs before the other request commits, so it misses
            return self::$lookups++ === 0
                ? null
                : self::withoutGlobalScopes()->where('id', $modelId)->first();
        }
    });
    $modelClass::$lookups = 0;

    $service = new class extends PendingChangesService
    {
        public function create(string $modelClass, array $data, string $modelId)
        {
            return DB::transaction(fn () => $this->handleCreate($modelClass, $data, $modelId));
        }
    };

    $model = $service->create($modelClass, ['sort' => 9], 'row-1');

    expect($model->id)->toBe('row-1')
        ->and(DB::table('racy_creates')->count())->toBe(1)
        ->and((int) DB::table('racy_creates')->where('id', 'row-1')->value('sort'))->toBe(9);

    Schema::dropIfExists('racy_creates');
});

test('an InventoryOutlet pivot can be reloaded with fresh() by its composite key', function () {
    Schema::dropIfExists('inventory_outlet');
    Schema::create('inventory_outlet', function (Blueprint $table) {
        $table->string('outlet_id');
        $table->string('inventory_id');
        $table->decimal('current_quantity', 16, 3)->default(0);
        $table->decimal('low_stock_threshold', 16, 3)->default(0);
        $table->timestamp('low_stock_notified_at')->nullable();
        $table->boolean('is_enabled')->default(true);
        $table->timestamps();
    });
    DB::table('inventory_outlet')->insert([
        ['outlet_id' => 'outlet-1', 'inventory_id' => 'inv-1', 'current_quantity' => 5],
        ['outlet_id' => 'outlet-1', 'inventory_id' => 'inv-2', 'current_quantity' => 7],
    ]);

    $pivot = InventoryOutlet::query()->where('inventory_id', 'inv-2')->first();
    $fresh = $pivot->fresh();

    expect($fresh)->not->toBeNull()
        ->and($fresh->inventory_id)->toBe('inv-2')
        ->and((float) $fresh->current_quantity)->toBe(7.0);
});

test('a failing data-change callback after commit does not fail the transaction', function () {
    $failing = new class extends Model
    {
        public function fresh($with = [])
        {
            throw new RuntimeException('cannot reload model');
        }
    };

    $provider = new DataSyncServiceProvider(app());
    $dispatch = (new ReflectionMethod($provider, 'dispatchDataChangeEvent'));

    $result = DB::transaction(function () use ($provider, $dispatch, $failing) {
        $dispatch->invoke($provider, $failing, 'updated');

        return 'committed';
    });

    expect($result)->toBe('committed');
});
