<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;


class AccessControl extends Model
{
    use HasFactory;
    use HasUlids;

    protected $fillable = [
        'id',
        'company_id',
        'duration',
        'start_date',
        'end_date',
        'is_active',
        'is_banned',
        'is_ban_email_sent',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_active' => 'boolean',
        'is_banned' => 'boolean',
        'is_ban_email_sent' => 'boolean',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
