<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PusherTriggerLog extends Model
{
    use HasUlids;

    protected $fillable = [
        'id',
        'event_class',
        'event_name',
        'category',
        'channels',
        'payload',
        'payload_hash',
        'is_duplicate',
        'duplicate_of_id',
    ];

    protected $casts = [
        'channels' => 'array',
        'payload' => 'array',
        'is_duplicate' => 'boolean',
    ];

    public function duplicateOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'duplicate_of_id');
    }
}
