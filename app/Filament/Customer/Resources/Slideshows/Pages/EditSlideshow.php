<?php

namespace App\Filament\Customer\Resources\Slideshows\Pages;

use App\Filament\Customer\Resources\Slideshows\SlideshowResource;
use Filament\Actions;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSlideshow extends EditRecord
{
    protected static string $resource = SlideshowResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->successNotificationTitle('Slideshow deleted')
                ->requiresConfirmation()
                ->modalHeading(fn($record) => 'Delete slideshow for ' . $record->outlet->name)
                ->modalIcon('heroicon-o-trash')
                ->icon('heroicon-o-trash')
                ->label('Delete slideshow')
                ->modalDescription('Are you sure you\'d like to delete this slideshow? This cannot be undone.')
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
        return 'Slideshow updated';
    }
}
