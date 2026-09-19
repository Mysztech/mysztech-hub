<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PusherTriggerLog extends Model
{
    use HasUlids;

    /** The event was fired and its push went through (or was queued for pushing). */
    public const STATUS_TRIGGERED = 'triggered';

    /** The push threw: Pusher/Reverb rejected it or could not be reached. */
    public const STATUS_FAILED = 'failed';

    /** The event returned no channels, so Laravel skipped the push without an error. */
    public const STATUS_NO_CHANNELS = 'no_channels';

    protected $fillable = [
        'id',
        'event_class',
        'event_name',
        'category',
        'status',
        'error_class',
        'error_message',
        'payload_bytes',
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

    /**
     * @return array<string, string>
     */
    public static function statusLabels(): array
    {
        return [
            self::STATUS_TRIGGERED => 'Triggered',
            self::STATUS_FAILED => 'Failed',
            self::STATUS_NO_CHANNELS => 'No channels (not pushed)',
        ];
    }

    public static function statusColor(?string $status): string
    {
        return match ($status) {
            self::STATUS_TRIGGERED => 'success',
            self::STATUS_FAILED => 'danger',
            self::STATUS_NO_CHANNELS => 'warning',
            default => 'gray',
        };
    }
}
