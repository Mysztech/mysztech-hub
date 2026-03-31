<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class TableSection extends Model
{
    use HasFactory;
    use HasUlids;
    use KeepsDeletedModels;
    protected $fillable = [
        'id',
        'name',
        'bg_color',
        'bg_texture_type',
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
