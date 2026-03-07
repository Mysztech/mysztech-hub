<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class Page extends Model
{
    use HasFactory;
    use HasUlids;
    use KeepsDeletedModels;
    
    protected $fillable = [
        'id',
        'outlet_id',
        'page_name',
        'sort',
        'created_at',
        'updated_at'
    ];

    protected $casts = [];

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class, 'outlet_id');
    }
}
