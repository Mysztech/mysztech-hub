<?php

namespace App\Models;

use App\Traits\KeepsDeletedPivots;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Khsing\World\Models\City;
use Khsing\World\Models\Country;
use Khsing\World\Models\Division;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class Outlet extends Model
{
    use HasFactory;
    use HasUlids;
    use KeepsDeletedModels;
    use KeepsDeletedPivots;

    protected $fillable = [
        'id',
        'name',
        'address',
        'phone_no',
        'description',
        'company_id',
        'is_enabled_open_order',
        'next_order_number',
        'postcode',
        'world_country_id',
        'world_city_id',
        'world_division_id',
        'created_at',
        'updated_at',
    ];

    protected $appends = [
        'full_address',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled_open_order' => 'boolean',
            'next_order_number' => 'integer',
        ];
    }

    public function receiptSetting(): HasOne
    {
        return $this->hasOne(ReceiptSetting::class, 'outlet_id');
    }

    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Item::class)->using(ItemOutlet::class)->withTimestamps(); // ->withPivot(['id'])
    }

    public function itemOutletPrices(): HasMany
    {
        return $this->hasMany(ItemOutletPrice::class);
    }

    public function inventories(): BelongsToMany
    {
        return $this->belongsToMany(Inventory::class)->using(InventoryOutlet::class)
            ->withPivot(['current_quantity', 'low_stock_threshold', 'low_stock_notified_at', 'is_enabled'])
            ->withTimestamps(); // ->withPivot(['id'])
    }

    public function suppliers(): BelongsToMany
    {
        return $this->belongsToMany(Supplier::class)->using(OutletSupplier::class)->withTimestamps(); // ->withPivot(['id'])
    }

    public function orderOptions(): HasMany
    {
        return $this->hasMany(OrderOption::class);
    }

    public function getOrderOptionCountAttribute(): int
    {
        return $this->orderOptions()->count();
    }

    public function predefinedOrders(): HasMany
    {
        return $this->hasMany(PredefinedOrder::class);
    }

    public function getOpenOrderCountAttribute(): int
    {
        return $this->predefinedOrders()->where('is_custom', false)->count();
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(Receipt::class);
    }

    public function onlineOrderingSetting(): HasOne
    {
        return $this->hasOne(OnlineOrderingSetting::class);
    }

    public function onlineOrders(): HasMany
    {
        return $this->hasMany(OnlineOrder::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function pages(): HasMany
    {
        return $this->hasMany(Page::class);
    }

    public function staffs(): BelongsToMany
    {
        return $this->belongsToMany(Staff::class)->using(OutletStaff::class)->withTimestamps(); // ->withPivot(['id'])
    }

    public function posDevices(): HasMany
    {
        return $this->hasMany(PosDevice::class);
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(Shift::class);
    }

    public function timecards(): HasMany
    {
        return $this->hasMany(Timecard::class);
    }

    public function modifiers(): BelongsToMany
    {
        return $this->belongsToMany(Modifier::class)->using(ModifierOutlet::class)->withTimestamps(); // ->withPivot(['id'])
    }

    public function getModifierCountAttribute(): int
    {
        return $this->modifiers()->count();
    }

    public function variants(): BelongsToMany
    {
        return $this->belongsToMany(Variant::class)->using(OutletVariant::class)->withTimestamps(); // ->withPivot(['id'])
    }

    public function paymentTypes(): BelongsToMany
    {
        return $this->belongsToMany(PaymentType::class)->using(OutletPaymentType::class)->withTimestamps(); // ->withPivot(['id'])
    }

    public function taxes(): BelongsToMany
    {
        return $this->belongsToMany(Tax::class)->using(OutletTax::class)->withTimestamps(); // ->withPivot(['id'])
    }

    public function discounts(): BelongsToMany
    {
        return $this->belongsToMany(Discount::class)->using(DiscountOutlet::class)->withTimestamps(); // ->withPivot(['id'])
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class, 'world_division_id');
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class, 'world_city_id');
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'world_country_id');
    }

    public function getFullAddressAttribute()
    {
        return strtoupper($this->address.', '.
            City::find($this->world_city_id)->name.', '.
            Division::find($this->world_division_id)->name);
        // Country::find($this->world_country_id)->name);
    }

    public function tables(): HasMany
    {
        return $this->hasMany(Table::class);
    }

    public function tableSections(): HasMany
    {
        return $this->hasMany(TableSection::class);
    }

    public function customers()
    {
        return $this->hasMany(Customer::class);
    }

    public function printerSettings()
    {
        return $this->hasMany(PrinterSetting::class);
    }

    public function receiptSettings()
    {
        return $this->hasMany(ReceiptSetting::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function slideshow()
    {
        return $this->hasOne(Slideshow::class);
    }

    public function deletedSaleItems()
    {
        return $this->hasMany(DeletedSaleItem::class);
    }
}
