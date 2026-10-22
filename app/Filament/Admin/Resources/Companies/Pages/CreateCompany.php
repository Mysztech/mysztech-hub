<?php

namespace App\Filament\Admin\Resources\Companies\Pages;

use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use App\Enums\SystemRoleEnum;
use App\Filament\Admin\Resources\Companies\CompanyResource;
use App\Models\Company;
use App\Models\RoleGroup;
use App\Models\Staff;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;

class CreateCompany extends CreateRecord
{
    protected static string $resource = CompanyResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Company registered';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $companyData['name'] = $data['name'];
        $companyData['world_country_id'] = $data['world_country_id'];
        $companyData['license_key'] = $data['license_key'];
        $companyData['registered_by'] = auth()->id(); // Record the admin who creates this company

        // Resellers may configure limits for companies they register. The admin
        // company scope prevents them from managing another reseller's companies.
        if (auth('admin')->check()) {
            foreach (['outlet_limit', 'pos_device_limit'] as $field) {
                if (array_key_exists($field, $data)) {
                    $companyData[$field] = $data[$field];
                }
            }
        }

        $record = Company::create($companyData);

        $record->save();

        return $record;
    }

    protected function afterCreate(): void
    {
        // create user
        $user = User::create([
            'name' => $this->data['username'],
            'email' => $this->data['email'],
            'password' => Hash::make($this->data['password']),
            'phone_no' => $this->data['phone_no'],
            'email_verified_at' => now(),
        ]);
        // create owner
        $role = RoleGroup::create([
            'name' => SystemRoleEnum::Owner()->label,
            'company_id' => $this->record->id,
            'roles' => PermissionEnum::toValues(),
        ]);
        // create staff
        $staff = $user->staff()->create([
            'pin' => $this->data['pin'],
            'company_id' => $this->record->id,
            'role_group_id' => $role->id,
        ]);
        // assign role
        $user->guard_name = 'web';
        $user->assignRole(RoleEnum::Staff()->label);
        $user->syncPermissions($role->roles);
    }
}
