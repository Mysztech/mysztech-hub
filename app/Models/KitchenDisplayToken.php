<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Laravel\Sanctum\PersonalAccessToken;

class KitchenDisplayToken extends Model
{
    use HasFactory;

    protected $fillable = ['kitchen_display_id', 'personal_access_token_id', 'token_hash', 'expires_at', 'revoked_at'];
    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    public function display(): BelongsTo { return $this->belongsTo(KitchenDisplay::class, 'kitchen_display_id'); }
    public function personalAccessToken(): BelongsTo { return $this->belongsTo(PersonalAccessToken::class); }
}
