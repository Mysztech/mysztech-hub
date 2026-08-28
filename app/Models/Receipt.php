<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\URL;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class Receipt extends Model
{
    use HasFactory;
    use HasUlids;
    use KeepsDeletedModels;

    protected $fillable = [
        'id',
        'show_uuid',
        'outlet_id',
        'shift_id',
        'staff_id',
        'staff_name',
        'ordered_by_staff_id',
        'ordered_by_staff_name',
        'customer_name',
        'cash',
        'refunded_receipt_id',
        'payment_type',
        'order_option',
        'receipt_status',
        'total_discount',
        'tax_percentage',
        'payable_amount',
        'cost',
        'gross_sale',
        'net_sale',
        'total_collected',
        'gross_profit',
        'pos_device_name',
        'pos_device_id',
        'order_option_id',
        'open_order_name',
        'adjusted_price',
        'total_taxes',
        'total_included_taxes',
        'total_cash_rounding',
        'remarks',
        'running_number',
        'is_change_payment_type',
        'table_name',
        'order_start_time',
        'order_end_time',
        'duration',
        'created_at',
        'updated_at',
        'customer_id',
        'split_amount',
    ];

    // Casts
    protected $casts = [
        'cash' => 'double',
        'total_discount' => 'double',
        'payable_amount' => 'double',
        'cost' => 'double',
        'gross_sale' => 'double',
        'net_sale' => 'double',
        'total_collected' => 'double',
        'gross_profit' => 'double',
        'adjusted_price' => 'double',
        'total_taxes' => 'double',
        'total_included_taxes' => 'double',
        'total_cash_rounding' => 'double',
        'is_change_payment_type' => 'boolean',
        'order_start_time' => 'datetime',
        'order_end_time' => 'datetime',
        'duration' => 'integer',
        'split_amount' => 'array',

    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function receiptItems(): HasMany
    {
        return $this->hasMany(ReceiptItem::class);
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }

    // Ordered By
    public function orderedBy(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'ordered_by_staff_id');
    }

    public function paymentType(): BelongsTo
    {
        return $this->belongsTo(PaymentType::class, 'payment_type', 'name');
    }

    public function getTaxAttribute(): string
    {
        return number_format(($this->gross_sale * $this->tax_percentage) / 100, 2);
    }

    public function getFormattedDateAttribute(): string
    {
        return $this->created_at->format('d-m-Y h:i A');
    }

    /**
     * Return the public, tamper-proof URL that the POS encodes in a digital-receipt QR code.
     *
     * The receipt ID alone is not enough to open the receipt: Laravel verifies the signature
     * on the public route before it is displayed.
     */
    public function digitalReceiptUrl(): string
    {
        return URL::signedRoute('digital-receipts.show', ['receipt' => $this->getKey()]);
    }

    /**
     * Return the signed PDF-download URL shown on the digital receipt page.
     */
    public function digitalReceiptDownloadUrl(): string
    {
        return URL::signedRoute('digital-receipts.download', ['receipt' => $this->getKey()]);
    }
}
