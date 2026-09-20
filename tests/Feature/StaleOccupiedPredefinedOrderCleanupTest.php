<?php

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Same approach as CleanupCommandsCompanyScopeTest: the real migrations are PostgreSQL-flavoured,
// so only the tables the command reads are built, in a throwaway in-memory SQLite database.

beforeEach(function () {
    $this->originalConnection = config('database.default');

    config([
        'database.connections.stale_occupied' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => false,
        ],
        'database.default' => 'stale_occupied',
        'data-cleanup.stale_occupied_after_hours' => 24,
    ]);
    DB::purge('stale_occupied');

    Schema::create('outlets', function ($t) {
        $t->string('id')->primary();
        $t->string('company_id')->nullable();
    });
    Schema::create('sales', function ($t) {
        $t->string('id')->primary();
        $t->string('outlet_id')->nullable();
        $t->string('table_id')->nullable();
        $t->string('predefined_order_id')->nullable();
        $t->timestamp('charged_at')->nullable();
        $t->timestamps();
    });
    Schema::create('sale_items', function ($t) {
        $t->string('id')->primary();
        $t->string('sale_id')->nullable();
    });
    Schema::create('tables', function ($t) {
        $t->string('id')->primary();
        $t->string('outlet_id')->nullable();
        $t->string('sale_id')->nullable();
        $t->string('predefined_order_id')->nullable();
        $t->integer('status')->nullable();
        $t->timestamps();
    });
    Schema::create('predefined_orders', function ($t) {
        $t->string('id')->primary();
        $t->string('outlet_id')->nullable();
        $t->string('name')->nullable();
        $t->boolean('is_occupied')->default(false);
        $t->string('remarks')->nullable();
        $t->integer('order_column')->nullable();
        $t->string('table_id')->nullable();
        $t->string('table_name')->nullable();
        $t->boolean('is_custom')->default(false);
        $t->timestamps();
    });

    DB::table('outlets')->insert([
        ['id' => 'outlet-a', 'company_id' => 'company-a'],
        ['id' => 'outlet-b', 'company_id' => 'company-b'],
    ]);

    Model::unsetEventDispatcher();
});

afterEach(function () {
    Model::setEventDispatcher(app('events'));
    config(['database.default' => $this->originalConnection]);
    DB::purge('stale_occupied');
});

function insertOpenOrder(string $id, string $outletId, array $attributes = []): void
{
    DB::table('predefined_orders')->insert($attributes + [
        'id' => $id,
        'outlet_id' => $outletId,
        'name' => $id,
        'is_occupied' => true,
        'is_custom' => false,
        'created_at' => now()->subDays(3),
        'updated_at' => now()->subDays(2),
    ]);
}

function isOccupied(string $id): bool
{
    return (bool) DB::table('predefined_orders')->where('id', $id)->value('is_occupied');
}

test('an occupied open order with no sale is set back to unoccupied once it is old enough', function () {
    insertOpenOrder('stale', 'outlet-a');

    $this->artisan('sales:cleanup-orphaned-predefined-orders')->assertSuccessful();

    expect(isOccupied('stale'))->toBeFalse();
});

test('the reset bumps updated_at so devices pull it', function () {
    insertOpenOrder('stale', 'outlet-a', ['updated_at' => now()->subDays(2)]);

    $this->artisan('sales:cleanup-orphaned-predefined-orders')->assertSuccessful();

    expect(DB::table('predefined_orders')->where('id', 'stale')->value('updated_at'))
        ->toBeGreaterThan(now()->subMinute()->toDateTimeString());
});

test('a recently updated occupied order is left alone in case its sale is still syncing', function () {
    insertOpenOrder('fresh', 'outlet-a', ['updated_at' => now()->subHour()]);

    $this->artisan('sales:cleanup-orphaned-predefined-orders')->assertSuccessful();

    expect(isOccupied('fresh'))->toBeTrue();
});

test('an occupied open order that has a sale is left alone', function () {
    insertOpenOrder('busy', 'outlet-a');
    DB::table('sales')->insert([
        'id' => 'sale-1',
        'outlet_id' => 'outlet-a',
        'predefined_order_id' => 'busy',
        'created_at' => now()->subDays(2),
        'updated_at' => now()->subDays(2),
    ]);

    $this->artisan('sales:cleanup-orphaned-predefined-orders')->assertSuccessful();

    expect(isOccupied('busy'))->toBeTrue()
        ->and(DB::table('sales')->where('id', 'sale-1')->exists())->toBeTrue();
});

test('an order left occupied by a sale deleted in the same run is reset in that run', function () {
    // The unoccupied order's sale is deleted by an earlier step; the second order is occupied
    // but its only sale is charged, so that sale is deleted too and the order is left with none.
    insertOpenOrder('freed', 'outlet-a');
    DB::table('sales')->insert([
        'id' => 'charged-sale',
        'outlet_id' => 'outlet-a',
        'predefined_order_id' => 'freed',
        'charged_at' => now()->subDay(),
        'created_at' => now()->subDays(2),
        'updated_at' => now()->subDays(2),
    ]);

    $this->artisan('sales:cleanup-orphaned-predefined-orders')->assertSuccessful();

    expect(DB::table('sales')->where('id', 'charged-sale')->exists())->toBeFalse()
        ->and(isOccupied('freed'))->toBeFalse();
});

test('custom open orders are not reset by this step', function () {
    // Custom orders with no sale are deleted by their own step, not reset.
    insertOpenOrder('custom', 'outlet-a', ['is_custom' => true]);

    $this->artisan('sales:cleanup-orphaned-predefined-orders')->assertSuccessful();

    expect(DB::table('predefined_orders')->where('id', 'custom')->exists())->toBeFalse();
});

test('--dry-run reports the reset without applying it', function () {
    insertOpenOrder('stale', 'outlet-a');

    $this->artisan('sales:cleanup-orphaned-predefined-orders', ['--dry-run' => true])
        ->expectsOutputToContain('Would set is_occupied to false')
        ->assertSuccessful();

    expect(isOccupied('stale'))->toBeTrue();
});

test('--company only resets that company\'s open orders', function () {
    insertOpenOrder('a-stale', 'outlet-a');
    insertOpenOrder('b-stale', 'outlet-b');

    $this->artisan('sales:cleanup-orphaned-predefined-orders', ['--company' => 'company-a'])->assertSuccessful();

    expect(isOccupied('a-stale'))->toBeFalse()
        ->and(isOccupied('b-stale'))->toBeTrue();
});

test('the grace period is configurable', function () {
    config(['data-cleanup.stale_occupied_after_hours' => 1]);
    insertOpenOrder('two-hours', 'outlet-a', ['updated_at' => now()->subHours(2)]);

    $this->artisan('sales:cleanup-orphaned-predefined-orders')->assertSuccessful();

    expect(isOccupied('two-hours'))->toBeFalse();
});
