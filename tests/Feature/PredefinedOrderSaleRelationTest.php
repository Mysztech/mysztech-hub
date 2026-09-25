<?php

use App\Models\PredefinedOrder;
use App\Models\Sale;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/*
 * On the pre-migrated Postgres test database the tables already exist and only
 * the rows created here are removed. On a bare SQLite database the two tables
 * are created and dropped around each test.
 */

beforeEach(function () {
    $this->createdTables = [];
    $this->createdIds = ['predefined_orders' => [], 'sales' => []];

    if (! Schema::hasTable('predefined_orders')) {
        Schema::create('predefined_orders', function ($table) {
            $table->string('id')->primary();
            $table->string('outlet_id')->nullable();
            $table->string('name')->nullable();
            $table->boolean('is_occupied')->default(false);
            $table->string('remarks')->nullable();
            $table->integer('order_column')->nullable();
            $table->string('table_id')->nullable();
            $table->string('table_name')->nullable();
            $table->boolean('is_custom')->default(false);
            $table->timestamps();
        });
        $this->createdTables[] = 'predefined_orders';
    }

    if (! Schema::hasTable('sales')) {
        Schema::create('sales', function ($table) {
            $table->string('id')->primary();
            $table->string('outlet_id')->nullable();
            $table->string('predefined_order_id')->nullable();
            $table->string('name')->nullable();
            $table->integer('running_number')->nullable();
            $table->timestamp('charged_at')->nullable();
            $table->timestamps();
        });
        $this->createdTables[] = 'sales';
    }
});

afterEach(function () {
    foreach ($this->createdTables as $table) {
        Schema::dropIfExists($table);
    }

    if (! in_array('sales', $this->createdTables, true)) {
        Sale::withoutGlobalScopes()->whereIn('id', $this->createdIds['sales'])->delete();
    }
    if (! in_array('predefined_orders', $this->createdTables, true)) {
        PredefinedOrder::withoutGlobalScopes()->whereIn('id', $this->createdIds['predefined_orders'])->delete();
    }
});

function makeOpenOrder(object $test, bool $occupied): PredefinedOrder
{
    $order = PredefinedOrder::create([
        'id' => (string) Str::ulid(),
        'name' => 'Open '.Str::random(4),
        'is_occupied' => $occupied,
    ]);
    $test->createdIds['predefined_orders'][] = $order->id;

    return $order;
}

function makeSaleFor(object $test, PredefinedOrder $order, string $name, int $runningNumber): Sale
{
    $sale = Sale::create([
        'id' => (string) Str::ulid(),
        'predefined_order_id' => $order->id,
        'name' => $name,
        'running_number' => $runningNumber,
    ]);
    $test->createdIds['sales'][] = $sale->id;

    return $sale;
}

it('exposes the sale name and running number of an occupied open order', function () {
    $order = makeOpenOrder($this, true);
    makeSaleFor($this, $order, 'Table 5 bill', 42);

    $loaded = PredefinedOrder::with('sale')->find($order->id);

    expect($loaded->sale->name)->toBe('Table 5 bill')
        ->and($loaded->sale->running_number)->toBe(42);
});

it('has no sale for an open order that nothing occupies', function () {
    $order = makeOpenOrder($this, false);

    expect(PredefinedOrder::with('sale')->find($order->id)->sale)->toBeNull();
});

it('picks the newest sale when more than one is linked', function () {
    $order = makeOpenOrder($this, true);
    makeSaleFor($this, $order, 'older', 1);
    usleep(2000); // ULIDs order by creation time; keep the two apart
    makeSaleFor($this, $order, 'newer', 2);

    expect(PredefinedOrder::with('sale')->find($order->id)->sale->name)->toBe('newer');
});
