<?php

namespace App\Filament\Customer\Resources\ReceiptSettings\Pages;

use App\Filament\Customer\Resources\ReceiptSettings\ReceiptSettingResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListReceiptSettings extends ListRecords
{
    protected static string $resource = ReceiptSettingResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
