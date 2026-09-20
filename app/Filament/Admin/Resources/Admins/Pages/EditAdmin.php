<?php

namespace App\Filament\Admin\Resources\Admins\Pages;

use App\Filament\Admin\Resources\Admins\AdminResource;
use App\Support\DeletionImpact;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Spatie\Permission\Models\Role;

class EditAdmin extends EditRecord
{
    protected static string $resource = AdminResource::class;

    protected ?string $selectedRole = null;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->modalContent(fn ($record) => DeletionImpact::view($record, [
                    'g0' => [
                        'label' => 'Account data',
                        'relations' => [
                            'Staff profile' => 'staff',
                            'Registered companies' => 'registeredCompanies',
                            'Error logs' => 'errorLogs',
                        ],
                    ],
                ])),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->selectedRole = $data['role'] ?? null;
        unset($data['role']);

        return $data;
    }

    protected function afterSave(): void
    {
        $admin = $this->record;

        if ($this->selectedRole) {
            // Remove existing admin guard roles
            $adminRoles = $admin->roles()->where('guard_name', 'admin')->get();
            foreach ($adminRoles as $role) {
                $admin->removeRole($role);
            }

            // Assign new role
            $role = Role::where('name', $this->selectedRole)
                ->where('guard_name', 'admin')
                ->first();

            if ($role) {
                $admin->assignRole($role);
            }
        }
    }
}
