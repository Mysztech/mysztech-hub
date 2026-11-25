<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class PurchaseOrder extends Model
{
    use HasFactory;
    use HasUlids;

    public const DRAFT = 'draft';
    public const ISSUED = 'issued';
    public const PARTIALLY_RECEIVED = 'partially_received';
    public const COMPLETED = 'completed';
    public const CANCELLED = 'cancelled';

    protected $fillable = [
        'company_id', 'outlet_id', 'supplier_id', 'number', 'status', 'expected_at', 'notes',
        'created_by_id', 'issued_by_id', 'issued_at', 'cancelled_by_id', 'cancelled_at', 'cancellation_reason',
    ];

    protected function casts(): array
    {
        return [
            'expected_at' => 'date',
            'issued_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public static function statuses(): array
    {
        return [
            self::DRAFT => 'Draft',
            self::ISSUED => 'Issued',
            self::PARTIALLY_RECEIVED => 'Partially received',
            self::COMPLETED => 'Completed',
            self::CANCELLED => 'Cancelled',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $order): void {
            if (! auth()->check() || ! $order->isDirty(['company_id', 'outlet_id', 'supplier_id'])) {
                return;
            }

            $user = auth()->user();
            if ($user->isAdmin()) {
                return;
            }

            $staff = $user->staff;
            if (! $staff || $order->company_id !== $staff->company_id || ! $staff->outlets()->whereKey($order->outlet_id)->exists()) {
                throw ValidationException::withMessages(['outlet_id' => 'You do not have access to this outlet.']);
            }

            $supplierIsAvailable = Outlet::withoutGlobalScopes()->whereKey($order->outlet_id)
                ->whereHas('suppliers', fn ($query) => $query->whereKey($order->supplier_id))
                ->exists();

            if (! $supplierIsAvailable) {
                throw ValidationException::withMessages(['supplier_id' => 'The selected supplier is not available at this outlet.']);
            }
        });
    }

    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
    public function outlet(): BelongsTo { return $this->belongsTo(Outlet::class); }
    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class); }
    public function createdBy(): BelongsTo { return $this->belongsTo(Staff::class, 'created_by_id'); }
    public function items(): HasMany { return $this->hasMany(PurchaseOrderItem::class); }
    public function receipts(): HasMany { return $this->hasMany(PurchaseOrderReceipt::class); }
}
