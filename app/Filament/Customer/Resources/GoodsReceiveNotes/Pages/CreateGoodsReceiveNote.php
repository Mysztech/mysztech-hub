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
        return app(GoodsReceiveNoteService::class)->receive(
            PurchaseOrder::findOrFail($data['purchase_order_id']),
            Auth::user()->staff,
            $data['lines'] ?? [],
            $data['submission_token'],
            $data['notes'] ?? null,
        );
    }

    protected function getRedirectUrl(): string
    {
        return GoodsReceiveNoteResource::getUrl('index');
    }
}
