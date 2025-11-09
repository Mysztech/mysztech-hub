<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TableSection extends Model
{
    use HasFactory;
    use HasUlids;

    protected $fillable = [
        'id',
        'name',
        'outlet_id',
        'created_at',
        'updated_at'
    ];

    protected $casts = [
        'name' => 'string',
    ];
    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }
    public function tables()
    {
        return $this->hasMany(Table::class);
    }
}
