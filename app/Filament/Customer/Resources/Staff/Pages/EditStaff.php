<?php

namespace App\Filament\Customer\Resources\Staff\Pages;

use App\Enums\RoleEnum;
use App\Filament\Customer\Resources\Staff\StaffResource;
use App\Models\User;
use App\Support\DeletionImpact;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditStaff extends EditRecord
{
    protected static string $resource = StaffResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->modalContent(fn ($record) => DeletionImpact::view($record, [
                    'g0' => [
                        'label' => 'Staff data',
                        'relations' => [
                            'Sales' => 'sales',
                            'Receipts' => 'receipts',
                            'Timecards' => 'timecards',
                            'Cash managements' => 'cashManagements',
                            'Shifts opened' => 'shiftsOpened',
                            'Shifts closed' => 'shiftsClosed',
                            'Inventory transactions' => 'inventoryTransactions',
                        ],
                    ],
                    'g1' => [
                        'label' => 'Links to this staff',
                        'note' => 'Only the link is removed. The outlets themselves are kept.',
                        'relations' => [
                            'Outlets' => 'outlets',
                        ],
                    ],
                ]))
                ->successNotificationTitle('Staff deleted')
                ->requiresConfirmation()
                ->modalHeading(fn ($record) => 'Delete '.$record->name.' staff')
                ->modalIcon('heroicon-o-trash')
                ->icon('heroicon-o-trash')
                ->label('Delete staff')
                ->modalDescription('Are you sure you\'d like to delete this staff? This cannot be undone.')
                ->modalSubmitActionLabel('Yes, delete it')
                // user cannot delete himself from the system.
                ->hidden(fn ($record) => $record->user->id == auth()->id())
                ->before(function ($record, $action) {

                    // do not allow user to delete staff with active shifts
                    if ($record->currentShift()->exists()) {
                        Notification::make()
                            ->title('Staff has active shift')
                            ->body('This staff currently has an active shift. Please end their current shift before deleting them.')
                            ->warning()
                            ->send();

                        $action->cancel();
                    }
                }),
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
        return 'Staff updated';
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $user = User::find($data['user_id']);
        if ($user->roles->count() == 0) {
            return $data;
        }
        $data['roles'] = $user->roles()->first()->id;

        $data['user'] = $user->toArray();

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        unset($data['user']['password_confirmation']);
        $user = User::find($this->record['user_id']);
        $user->update($data['user']);
        unset($data['user']);

        return ['user_id' => $user->id, ...$data];
    }

    protected function afterSave(): void
    {

        $roles = $this->record->roleGroup->roles;
        $user = $this->record->user;
        $user->syncPermissions($roles);
        $this->record->user->assignRole(RoleEnum::Staff()->label);
        $user->update(['updated_at' => now()]);
    }
}
