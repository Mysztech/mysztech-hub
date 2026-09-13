<?php

namespace App\Filament\Customer\Resources\OnlineOrders\Pages;

use App\Filament\Customer\Resources\OnlineOrders\OnlineOrderResource;
use Filament\Resources\Pages\ListRecords;

class ListOnlineOrders extends ListRecords
{
    protected static string $resource = OnlineOrderResource::class;
}
