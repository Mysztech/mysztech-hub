<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrderReceipt extends Model
{
    use HasFactory;
    use HasUlids;

    protected $fillable = ['purchase_order_id', 'company_id', 'outlet_id', 'supplier_id', 'submission_token', 'received_by_id', 'received_at', 'notes'];

    protected function casts(): array { return ['received_at' => 'datetime']; }

    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
    public function outlet(): BelongsTo { return $this->belongsTo(Outlet::class); }
    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class); }
    public function purchaseOrder(): BelongsTo { return $this->belongsTo(PurchaseOrder::class); }
    public function receivedBy(): BelongsTo { return $this->belongsTo(Staff::class, 'received_by_id'); }
    public function items(): HasMany { return $this->hasMany(PurchaseOrderReceiptItem::class); }
}
