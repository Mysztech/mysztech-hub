<?php

namespace App\Filament\Customer\Resources\PurchaseOrders\Pages;

use App\Filament\Customer\Resources\PurchaseOrders\PurchaseOrderResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreatePurchaseOrder extends CreateRecord
{
    protected static string $resource = PurchaseOrderResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $staff = Auth::user()->staff;
        $data['company_id'] = $staff->company_id;
        $data['created_by_id'] = $staff->id;

        return $data;
    }
}
