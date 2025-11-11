<?php

namespace App\Models;

use App\Observers\ItemRepresentationObserver;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class ItemRepresentation extends Model
{
    use HasFactory;
    use HasUlids;

    protected $fillable = [
        'id',
        'color',
        'shape',
        'use_image',
        'image_path',
        'image_name',
        'created_at',
        'updated_at'
    ];

    protected $casts = [
        'use_image' => 'boolean',
    ];

    protected $appends = [
        'download_url'
    ];

    /**
     * Get the item that uses this representation.
     */
    public function item(): HasOne
    {
        return $this->hasOne(Item::class, 'item_representation_id');
    }

    public function getDownloadUrlAttribute()
    {
        return $this->image_path ? Storage::disk('item')->url($this->image_path) : null;
    }

    /**
     * Get the outlets associated with this item representation through its related item.
     * This relationship is used by the DispatchesDataChangeEvents trait to notify relevant shifts.
     */
    public function outlets()
    {
        // Get the related item
        $item = $this->item;

        // If there's no related item, return an empty collection
        if (!$item) {
            return collect([]);
        }

        // Return the outlets from the related item
        return $item->outlets;
    }
}
