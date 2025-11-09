<?php

namespace App\Filament\Customer\Resources\RoleGroups\Pages;

use App\Filament\Customer\Resources\RoleGroups\RoleGroupResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateRoleGroup extends CreateRecord
{
    protected static string $resource = RoleGroupResource::class;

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
        return 'Role created';
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['company_id'] = auth()->user()->staff->company_id;
        $perms = array_filter($data, fn($item) => is_bool($item) && $item == true);
        $perms = array_keys($perms);
        $data['roles'] = $perms;

        // Remove individual permission fields from data array
        foreach ($perms as $perm) {
            unset($data[$perm]);
        }

        // Also remove any other boolean fields that might be permissions but were set to false
        foreach ($data as $key => $value) {
            if (is_bool($value)) {
                unset($data[$key]);
            }
        }

        return $data;
    }
}
