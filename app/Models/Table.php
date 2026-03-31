<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class Table extends Model
{
    use HasFactory;
    use HasUlids;
    use KeepsDeletedModels;
    protected $fillable = [
        'id',
        'table_section_id',
        'left',
        'top',
        'scale',
        'rotation',
        'width',
        'height',
        'name',
        'type',
        'color',
        'status',
        'staff_id',
        'sale_id',
        'predefined_order_id',
        'seats',
        'remarks',
        'order_start_time',
        'order_end_time',
        'outlet_id',
        'created_at',
        'updated_at'
    ];

    protected $casts = [
        'left' => 'double',
        'top' => 'double',
        'scale' => 'double',
        'rotation' => 'double',
        'width' => 'double',
        'height' => 'double',
        'status' => 'integer',
        'seats' => 'integer',
        'order_start_time' => 'datetime',
        'order_end_time' => 'datetime',
    ];
    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }
    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }
    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }
    public function predefinedOrder()
    {
        return $this->belongsTo(PredefinedOrder::class);
    }

    public function tableSection()
    {
        return $this->belongsTo(TableSection::class);
    }
}
