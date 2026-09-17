<?php

namespace App\Models;

use App\Enums\PrintReceiptCacheStatusEnum;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class PrintReceiptCache extends Model
{
    use HasFactory, HasUlids;
    use KeepsDeletedModels;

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
        // 'status' => PrintReceiptCacheStatusEnum::class,
        'created_at' => 'datetime',
        'printed_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function sale()
    {
        return $this->belongsTo(Sale::class, 'sale_id', 'id');
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class, 'outlet_id', 'id');
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class, 'shift_id', 'id');
    }

    public function departmentPrinter()
    {
        return $this->belongsTo(DepartmentPrinter::class, 'department_printer_id', 'id');
    }

    public function printerSetting()
    {
        return $this->belongsTo(PrinterSetting::class, 'printer_setting_id', 'id');
    }

    public function posDevice()
    {
        return $this->belongsTo(PosDevice::class, 'pos_device_id', 'id');
    }

    /**
     * Delete the failed print receipt cache records belonging to a closed shift.
     */
    public static function deleteForClosedShift(string $shiftId): int
    {
        // The `status` column's cast is commented out above, so Eloquent
        // never coerces this comparison value -- it goes to the driver
        // exactly as given. The migration creates `status` as a Postgres
        // varchar with a CHECK constraint (Laravel has no native enum type
        // there), but PrintReceiptCacheStatusEnum::Failed()->value is a
        // plain PHP int. Under this connection's emulated prepares (see
        // App\Database\PostgresConnection), an int binds as a bare,
        // unquoted numeric literal, and Postgres has no integer -> varchar
        // comparison operator, failing with SQLSTATE[42883]. Cast to string
        // so it binds as a quoted literal instead.
        return static::where('shift_id', $shiftId)
            ->where('status', (string) PrintReceiptCacheStatusEnum::Failed()->value)
            ->delete();
    }
}
