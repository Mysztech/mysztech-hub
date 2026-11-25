<?php

use App\Models\Inventory;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Staff;
use App\Models\Supplier;
use App\Services\GoodsReceiveNoteService;
use App\Services\PurchaseOrderService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

beforeEach(function () {
    if (Schema::hasTable('purchase_orders')) {
        $this->markTestSkipped('Uses a small throwaway schema.');
    }

    Schema::create('outlets', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('company_id')->nullable();
        $table->timestamps();
    });
    Schema::create('suppliers', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->timestamps();
    });
    Schema::create('staff', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('company_id')->nullable();
        $table->timestamps();
    });
    Schema::create('outlet_staff', function (Blueprint $table) {
        $table->string('outlet_id');
        $table->string('staff_id');
    });
    Schema::create('outlet_supplier', function (Blueprint $table) {
        $table->string('outlet_id');
        $table->string('supplier_id');
    });
    Schema::create('inventories', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('company_id')->nullable();
        $table->string('name');
        $table->decimal('current_quantity', 16, 3)->default(0);
        $table->timestamps();
    });
    Schema::create('inventory_outlet', function (Blueprint $table) {
        $table->string('inventory_id');
        $table->string('outlet_id');
        $table->decimal('current_quantity', 16, 3)->default(0);
        $table->timestamps();
    });
    Schema::create('inventory_transactions', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('inventory_id');
        $table->string('company_id')->nullable();
        $table->string('outlet_id')->nullable();
        $table->string('type');
        $table->string('reason')->nullable();
        $table->decimal('quantity', 16, 3)->nullable();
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
    Schema::create('purchase_orders', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('company_id');
        $table->string('outlet_id');
        $table->string('supplier_id');
        $table->string('number');
        $table->string('status');
        $table->date('expected_at')->nullable();
        $table->text('notes')->nullable();
        $table->string('created_by_id')->nullable();
        $table->string('issued_by_id')->nullable();
        $table->timestamp('issued_at')->nullable();
        $table->string('cancelled_by_id')->nullable();
        $table->timestamp('cancelled_at')->nullable();
        $table->text('cancellation_reason')->nullable();
        $table->timestamps();
    });
    Schema::create('purchase_order_items', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('purchase_order_id');
        $table->string('inventory_id');
        $table->string('name');
        $table->decimal('ordered_quantity', 16, 3);
        $table->decimal('unit_cost', 16, 4)->nullable();
        $table->timestamps();
    });
    Schema::create('purchase_order_receipts', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('purchase_order_id')->nullable();
        $table->string('company_id')->nullable();
        $table->string('outlet_id')->nullable();
        $table->string('supplier_id')->nullable();
        $table->uuid('submission_token');
        $table->string('received_by_id')->nullable();
        $table->timestamp('received_at');
        $table->text('notes')->nullable();
        $table->timestamps();
    });
    Schema::create('purchase_order_receipt_items', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('purchase_order_receipt_id');
        $table->string('purchase_order_item_id')->nullable();
        $table->string('inventory_id')->nullable();
        $table->decimal('received_quantity', 16, 3);
        $table->string('inventory_transaction_id');
        $table->timestamps();
    });

    $this->outletId = (string) Str::ulid();
    $this->supplierId = (string) Str::ulid();
    $this->inventoryId = (string) Str::ulid();
    $this->staff = Staff::forceCreate(['id' => (string) Str::ulid(), 'company_id' => 'company-1']);
    DB::table('outlets')->insert(['id' => $this->outletId, 'company_id' => 'company-1']);
    Supplier::forceCreate(['id' => $this->supplierId]);
    DB::table('outlet_staff')->insert(['outlet_id' => $this->outletId, 'staff_id' => $this->staff->id]);
    DB::table('outlet_supplier')->insert(['outlet_id' => $this->outletId, 'supplier_id' => $this->supplierId]);
    Inventory::forceCreate(['id' => $this->inventoryId, 'company_id' => 'company-1', 'name' => 'Flour', 'current_quantity' => 2]);
    DB::table('inventory_outlet')->insert(['inventory_id' => $this->inventoryId, 'outlet_id' => $this->outletId, 'current_quantity' => 2]);
});

afterEach(fn () => Schema::dropAllTables());

it('assigns the next purchase-order number for an outlet', function () {
    $service = app(PurchaseOrderService::class);

    $first = $service->create($this->staff, ['outlet_id' => $this->outletId, 'supplier_id' => $this->supplierId]);
    $second = $service->create($this->staff, ['outlet_id' => $this->outletId, 'supplier_id' => $this->supplierId]);

    expect($first->number)->toBe('PO-0001')
        ->and($second->number)->toBe('PO-0002');
});

it('creates a goods receive note once and records the stock movement', function () {
    $order = PurchaseOrder::forceCreate([
        'id' => (string) Str::ulid(), 'company_id' => 'company-1', 'outlet_id' => $this->outletId,
        'supplier_id' => $this->supplierId, 'number' => 'PO-001', 'status' => PurchaseOrder::DRAFT,
    ]);
    $item = $order->items()->create([
        'inventory_id' => $this->inventoryId, 'name' => 'Flour', 'ordered_quantity' => 5, 'unit_cost' => 3.5,
    ]);
    $purchaseOrderService = app(PurchaseOrderService::class);
    $service = app(GoodsReceiveNoteService::class);

    $purchaseOrderService->issue($order, $this->staff);
    $token = (string) Str::uuid();
    $receipt = $service->receive($order, $this->staff, [['purchase_order_item_id' => $item->id, 'received_quantity' => 3]], $token);
    $repeat = $service->receive($order, $this->staff, [['purchase_order_item_id' => $item->id, 'received_quantity' => 3]], $token);

    expect($receipt->id)->toBe($repeat->id)
        ->and($order->fresh()->status)->toBe(PurchaseOrder::PARTIALLY_RECEIVED)
        ->and((float) DB::table('inventory_outlet')->where('inventory_id', $this->inventoryId)->value('current_quantity'))->toBe(5.0)
        ->and(DB::table('inventory_transactions')->count())->toBe(1)
        ->and(DB::table('purchase_order_receipt_items')->count())->toBe(1);

    $service->receive($order, $this->staff, [['purchase_order_item_id' => $item->id, 'received_quantity' => 2]], (string) Str::uuid());

    expect($order->fresh()->status)->toBe(PurchaseOrder::COMPLETED)
        ->and((float) DB::table('inventory_outlet')->where('inventory_id', $this->inventoryId)->value('current_quantity'))->toBe(7.0)
        ->and(DB::table('purchase_order_receipt_items')->count())->toBe(2);
});

it('receives an item with no unit cost', function () {
    $order = PurchaseOrder::forceCreate([
        'id' => (string) Str::ulid(), 'company_id' => 'company-1', 'outlet_id' => $this->outletId,
        'supplier_id' => $this->supplierId, 'number' => 'PO-002', 'status' => PurchaseOrder::DRAFT,
    ]);
    $item = $order->items()->create([
        'inventory_id' => $this->inventoryId, 'name' => 'Flour', 'ordered_quantity' => 2, 'unit_cost' => null,
    ]);

    app(PurchaseOrderService::class)->issue($order, $this->staff);
    $service = app(GoodsReceiveNoteService::class);
    $service->receive($order, $this->staff, [['purchase_order_item_id' => $item->id, 'received_quantity' => 2]], (string) Str::uuid());

    expect(DB::table('inventory_transactions')->value('unit_cost'))->toBeNull()
        ->and((float) DB::table('inventory_transactions')->value('total_cost'))->toBe(0.0);
});

it('receives stock without a purchase order', function () {
    $receipt = app(GoodsReceiveNoteService::class)->receive(
        null,
        $this->staff,
        [['inventory_id' => $this->inventoryId, 'received_quantity' => 4, 'unit_cost' => 3.5]],
        (string) Str::uuid(),
        'Delivered directly by the supplier.',
        $this->outletId,
        $this->supplierId,
    );

    expect($receipt->purchase_order_id)->toBeNull()
        ->and($receipt->outlet_id)->toBe($this->outletId)
        ->and((float) DB::table('inventory_outlet')->where('inventory_id', $this->inventoryId)->value('current_quantity'))->toBe(6.0)
        ->and((float) DB::table('inventory_transactions')->value('unit_cost'))->toBe(3.5)
        ->and(DB::table('purchase_order_receipt_items')->value('purchase_order_item_id'))->toBeNull();
});
