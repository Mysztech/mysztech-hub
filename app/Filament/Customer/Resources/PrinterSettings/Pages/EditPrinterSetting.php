<?php

namespace App\Filament\Customer\Resources\PrinterSettings\Pages;

use App\Filament\Customer\Resources\PrinterSettings\PrinterSettingResource;
use App\Models\Category;
use Filament\Resources\Pages\EditRecord;

class EditPrinterSetting extends EditRecord
{
    protected static string $resource = PrinterSettingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->getCancelFormAction(),
            $this->getSaveFormAction()->formId('form'),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        if ($data['categories'] != null)
            $data['categories'] = Category::whereIn('id', $data['categories'])->pluck('id');
        return $data;
    }
}
