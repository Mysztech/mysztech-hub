<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Khsing\World\Models\City;
use Khsing\World\Models\Country;
use Khsing\World\Models\Division;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class Customer extends Model
{
    use HasFactory;
    use HasUlids;
    use KeepsDeletedModels;

    protected $fillable = [
        'id',
        'company_id',
        'name',
        'email',
        'phone_no',
        'address',
        'postcode',
        'world_city_id',
        'world_division_id',
        'world_country_id',
        'note',
        'created_at',
        'updated_at'
    ];

    public function receipts()
    {
        return $this->hasMany(Receipt::class);
    }

    public function onlineOrders()
    {
        return $this->hasMany(OnlineOrder::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class, 'world_city_id');
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class, 'world_city_id');
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'world_city_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }
}
