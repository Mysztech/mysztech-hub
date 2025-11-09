<?php

namespace App\Filament\Customer\Resources\DepartmentPrinters\Pages;

use Filament\Actions;
use App\Models\Category;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Resources\Pages\EditRecord;
use App\Filament\Customer\Resources\DepartmentPrinters\DepartmentPrinterResource;
use Filament\Notifications\Notification;

class EditDepartmentPrinter extends EditRecord
{
    protected static string $resource = DepartmentPrinterResource::class;

    protected function getHeaderActions(): array
    {
        return [

            DeleteAction::make()
                ->successNotificationTitle('Department printer deleted')
                ->requiresConfirmation()
                ->modalHeading(fn($record) => 'Delete ' . $record->name . ' department printer')
                ->modalIcon('heroicon-o-trash')
                ->icon('heroicon-o-trash')
                ->label('Delete department printer')
                ->modalDescription('Are you sure you\'d like to delete this department printer?.')
                ->modalSubmitActionLabel('Yes, delete it'),

            $this->getCancelFormAction(),
            $this->getSaveFormAction()->formId('form'),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }


    protected function getActions(): array
    {
        return [
            DeleteAction::make(),

        ];
    }



    protected function mutateFormDataBeforeFill(array $data): array
    {
        if ($data['categories'] != null)
            $data['categories'] = Category::whereIn('id', $data['categories'])->pluck('id');
        return $data;
    }


    protected function getSavedNotificationTitle(): ?string
    {
        return 'Department printer updated';
    }
}
