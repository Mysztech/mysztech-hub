<?php

namespace App\Filament\Customer\Resources\DepartmentPrinters\Pages;

use App\Filament\Customer\Resources\DepartmentPrinters\DepartmentPrinterResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateDepartmentPrinter extends CreateRecord
{
    protected static string $resource = DepartmentPrinterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->getCancelFormAction(),
            ...(static::canCreateAnother() ? [$this->getCreateAnotherFormAction()] : []),
            $this->getCreateFormAction()
                ->formId('form'),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {

        $data['company_id'] = auth()->user()->staff()->first()->company_id;

        return $data;
    }

}
