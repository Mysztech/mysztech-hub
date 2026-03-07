<?php

namespace App\Filament\Customer\Resources\Staff\Pages;

use App\Enums\RoleEnum;
use App\Filament\Customer\Resources\Staff\StaffResource;
use App\Models\User;
use App\Services\DataChangeEventService;
use Filament\Resources\Pages\CreateRecord;

class CreateStaff extends CreateRecord
{
    protected static string $resource = StaffResource::class;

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

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Staff created';
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        unset($data['user']['password_confirmation']);
        $user = User::create($data['user']);
        unset($data['user']);
        return ['user_id' => $user->id, ...$data];
    }

    protected function afterCreate(): void
    {
        $roles = $this->record->roleGroup->roles;
        $user = $this->record->user;
        $user->syncPermissions($roles);
        $this->record->user->assignRole(RoleEnum::Staff()->label);

        // Manually dispatch the User created event to Pusher
        // This is necessary because the User is created in mutateFormDataBeforeCreate
        // before Filament's lifecycle hooks fire, so FilamentDataSyncProvider misses it
        app(DataChangeEventService::class)->dispatchDataChangeEvent($user, 'created');
    }
}
