<?php

namespace App\Filament\Customer\Resources\Slideshows\Pages;

use App\Filament\Customer\Resources\Slideshows\SlideshowResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateSlideshow extends CreateRecord
{
    protected static string $resource = SlideshowResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->getCancelFormAction(),
            $this->getCreateFormAction()
                ->formId('form'),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }


    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Slideshow created';
    }
}
