<?php

namespace App\Filament\Admin\Resources\Admins\Pages;

use App\Filament\Admin\Resources\Admins\AdminResource;
use Filament\Resources\Pages\CreateRecord;
use Spatie\Permission\Models\Role;

class CreateAdmin extends CreateRecord
{
    protected static string $resource = AdminResource::class;

    protected ?string $selectedRole = null;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->selectedRole = $data['role'] ?? null;
        unset($data['role']);
        return $data;
    }

    protected function afterCreate(): void
    {
        $admin = $this->record;

        if ($this->selectedRole) {
            $role = Role::where('name', $this->selectedRole)
                ->where('guard_name', 'admin')
                ->first();

            if ($role) {
                $admin->assignRole($role);
            }
        }
    }
}
