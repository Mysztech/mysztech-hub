<?php

namespace App\Filament\Customer\Resources\Outlets\Pages;

use App\Filament\Customer\Resources\Outlets\OutletResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditOutlet extends EditRecord
{
    protected static string $resource = OutletResource::class;


    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->successNotificationTitle('Outlet deleted')
                ->requiresConfirmation()
                ->modalHeading(fn($record) => 'Delete ' . $record->name . ' outlet')
                ->modalIcon('heroicon-o-trash')
                ->icon('heroicon-o-trash')
                ->label('Delete outlet')
                ->modalDescription('Are you sure you\'d like to delete this outlet? This cannot be undone.')
                ->modalSubmitActionLabel('Yes, delete it'),
            $this->getCancelFormAction(),
            $this->getSaveFormAction()->formId('form'),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }
    protected function getSavedNotificationTitle(): ?string
    {
        return 'Outlet updated';
    }
}
