<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrderItem extends Model
{
    use HasFactory;
    use HasUlids;

    protected $fillable = ['inventory_id', 'name', 'ordered_quantity', 'unit_cost'];

    protected function casts(): array
    {
        return ['ordered_quantity' => 'decimal:3', 'unit_cost' => 'decimal:4'];
    }

    public function purchaseOrder(): BelongsTo { return $this->belongsTo(PurchaseOrder::class); }
    public function inventory(): BelongsTo { return $this->belongsTo(Inventory::class); }
    public function receiptItems(): HasMany { return $this->hasMany(PurchaseOrderReceiptItem::class); }
}
