<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class PrinterSetting extends Model
{
    use HasFactory;
    use HasUlids;
    use KeepsDeletedModels;

    protected $fillable = [
        'id',
        'name',
        'model',
        'interface',
        'identifier_address',
        'mac_address',
        'paper_width',
        'print_receipt_bills',
        'print_orders',
        'automatically_print_receipt',
        'is_for_drawer',
        'categories',
        'department_printer_json',
        'outlet_id',
        'custom_cd_command',
        'pos_device_id',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'categories' => 'array',
        'department_printer_json' => 'array',
        'automatically_print_receipt' => 'boolean',
        'is_for_drawer' => 'boolean',
    ];

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }

    public function posDevice()
    {
        return $this->belongsTo(PosDevice::class);
    }
}
