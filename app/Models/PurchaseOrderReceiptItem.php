<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrderReceiptItem extends Model
{
    use HasFactory;
    use HasUlids;

    protected $fillable = ['purchase_order_item_id', 'inventory_id', 'received_quantity', 'inventory_transaction_id'];

    protected function casts(): array { return ['received_quantity' => 'decimal:3']; }

    public function receipt(): BelongsTo { return $this->belongsTo(PurchaseOrderReceipt::class, 'purchase_order_receipt_id'); }
    public function purchaseOrderItem(): BelongsTo { return $this->belongsTo(PurchaseOrderItem::class); }
    public function inventory(): BelongsTo { return $this->belongsTo(Inventory::class); }
    public function inventoryTransaction(): BelongsTo { return $this->belongsTo(InventoryTransaction::class); }
}
