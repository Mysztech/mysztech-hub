<?php

namespace App\Filament\Customer\Resources\Categories\Pages;

use App\Filament\Customer\Resources\Categories\CategoryResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCategory extends EditRecord
{
    protected static string $resource = CategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->before(function ($action, $record) {
                    if ($record->items()->exists()) {
                        \Filament\Notifications\Notification::make()
                            ->title('Cannot Delete Category')
                            ->body('This category still has items assigned. Please remove or reassign them first.')
                            ->danger()
                            ->send();

                        $action->halt();
                    }
                })
                ->successNotificationTitle('Category deleted')
                ->requiresConfirmation()
                ->modalHeading(fn($record) => 'Delete ' . $record->name . ' category')
                ->modalIcon('heroicon-o-trash')
                ->icon('heroicon-o-trash')
                ->label('Delete category')
                ->modalDescription('Are you sure you\'d like to delete this category? This cannot be undone.')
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
        return 'Category updated';
    }
}
