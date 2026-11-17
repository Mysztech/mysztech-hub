<?php

namespace App\Filament\Customer\Resources\PurchaseOrders\Pages;

use App\Filament\Customer\Resources\PurchaseOrders\PurchaseOrderResource;
use App\Models\PurchaseOrder;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;

class EditPurchaseOrder extends EditRecord
{
    protected static string $resource = PurchaseOrderResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['selected_inventory_ids'] = $this->record->items()->pluck('inventory_id')->all();

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if ($this->record->status !== PurchaseOrder::DRAFT) {
            throw ValidationException::withMessages(['status' => 'Only draft purchase orders can be edited.']);
        }

        return $data;
    }
}
