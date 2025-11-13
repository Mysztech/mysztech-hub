<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class CategoryModifier extends Pivot
{
    use HasFactory;
    use KeepsDeletedModels;


    protected $table = 'category_modifier';

    protected $fillable = ['modifier_id', 'category_id', 'created_at', 'updated_at'];

    public function modifier()
    {
        return $this->belongsTo(Modifier::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }
}
