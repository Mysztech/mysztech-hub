<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class ErrorLog extends Model
{
    use HasFactory;
    use HasUlids;
    use KeepsDeletedModels;
    protected $fillable = [
        'id',
        'description',
        'pos_device_id',
        'device_name',
        'user_id',
        'current_user_name',
        'created_at',
        'updated_at'
    ];

    public function posDevice()
    {
        return $this->belongsTo(PosDevice::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
