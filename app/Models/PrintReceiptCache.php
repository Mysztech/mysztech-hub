<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Enums\PrintReceiptCacheStatusEnum;

class PrintReceiptCache extends Model
{
    use HasFactory;

    protected $table = 'print_receipt_cache';

    protected $fillable = [
        'id',
        'sale_id',
        'outlet_id',
        'shift_id',
        'print_type',
        'order_number',
        'table_number',
        'paper_width',
        'print_data',             // JSON
        'department_printer_id',
        'printer_setting_id',
        'status',
        'printed_attempts',
        'last_error',
        'created_at',
        'printed_at',
        'updated_at',
        'pos_device_id',
    ];

    protected $casts = [
        'order_number' => 'integer',
        'printed_attempts' => 'integer',
        'print_data' => 'array',
        'status' => PrintReceiptCacheStatusEnum::class,
        'created_at' => 'datetime',
        'printed_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function posDevice()
    {
        return $this->belongsTo(PosDevice::class, 'pos_device_id', 'id');
    }
}