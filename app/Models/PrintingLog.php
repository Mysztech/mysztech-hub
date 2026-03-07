<?php

namespace App\Models;

use Database\Factories\PrintingLogFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class PrintingLog extends Model
{
    /** @use HasFactory<PrintingLogFactory> */
    use HasFactory, HasUlids;
    use KeepsDeletedModels;

    protected $fillable = [
        'id',
        'printer_name',
        'printer_ip',
        'printer_model',
        'pos_device_name',
        'pos_device_id',
        'reason',
        'staff_name',
        'status', //Success Failed
        'shift_id',
        'shift_start_at', //in case shift was deleted
        'company_id',
        'printer_interface',
        'created_at',
        'updated_at',
    ];

    protected $casts = ['shift_start_at' => 'datetime:d-m-Y h:i A'];

    public function shift()
    {
        return $this->belongsTo(Shift::class);
    }


    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function posDevice()
    {
        return $this->belongsTo(PosDevice::class);
    }
}
