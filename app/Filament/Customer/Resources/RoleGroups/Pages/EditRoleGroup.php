<?php

namespace App\Filament\Customer\Resources\RoleGroups\Pages;

use App\Enums\SystemRoleEnum;
use App\Filament\Customer\Resources\RoleGroups\RoleGroupResource;
use App\Support\DeletionImpact;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;

class EditRoleGroup extends EditRecord
{
    protected static string $resource = RoleGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->modalContent(fn ($record) => DeletionImpact::view($record, [
                    'g0' => [
                        'label' => 'Role group data',
                        'relations' => [
                            'Staff using this role group' => 'staffs',
                        ],
                    ],
                    'g1' => [
                        'label' => 'Links to this role group',
                        'note' => 'Only the link is removed. The outlets themselves are kept.',
                        'relations' => [
                            'Outlets' => 'outlets',
                        ],
                    ],
                ]))
                ->visible($this->record->name != SystemRoleEnum::Owner()->label),
            $this->getCancelFormAction(),
            $this->getSaveFormAction()->formId('form')
                ->visible($this->record->name != SystemRoleEnum::Owner()->label),
        ];
    }

    public function getBreadcrumb(): string
    {
        // Owner can only view role groups and not edit them
        if ($this->record->name == SystemRoleEnum::Owner()->label) {
            return 'View';
        } else {
            return parent::getBreadcrumb();
        }
    }

    public function getHeading(): string|Htmlable
    {
        if ($this->record->name == SystemRoleEnum::Owner()->label) {
            return 'View Role Group';
        } else {
            return parent::getHeading();
        }
    }

    protected function getFormActions(): array
    {
        return [];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['user_id'] = auth()->id();
        foreach ($data['roles'] as $role) {
            $data[$role] = true;
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['company_id'] = auth()->user()->staff->company_id;
        $perms = array_filter($data, fn ($item) => is_bool($item) && $item == true);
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
