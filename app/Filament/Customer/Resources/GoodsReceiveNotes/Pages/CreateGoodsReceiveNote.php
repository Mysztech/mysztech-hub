<?php

namespace App\Filament\Customer\Resources\GoodsReceiveNotes\Pages;

use App\Filament\Customer\Resources\GoodsReceiveNotes\GoodsReceiveNoteResource;
use App\Models\PurchaseOrder;
use App\Services\GoodsReceiveNoteService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class CreateGoodsReceiveNote extends CreateRecord
{
    protected static string $resource = GoodsReceiveNoteResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $purchaseOrder = filled($data['purchase_order_id'] ?? null) ? PurchaseOrder::findOrFail($data['purchase_order_id']) : null;

        return app(GoodsReceiveNoteService::class)->receive(
            $purchaseOrder,
            Auth::user()->staff,
            GoodsReceiveNoteResource::linesForReceipt($data['lines'] ?? [], (bool) $purchaseOrder),
            $data['submission_token'],
            $data['notes'] ?? null,
            $data['outlet_id'] ?? null,
            $data['supplier_id'] ?? null,
        );
    }

    protected function getRedirectUrl(): string
    {
        return GoodsReceiveNoteResource::getUrl('index');
    }
}
