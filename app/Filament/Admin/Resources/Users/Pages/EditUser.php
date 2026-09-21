<?php

namespace App\Filament\Admin\Resources\Users\Pages;

use App\Filament\Actions\ImpersonateCustomer;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Support\DeletionImpact;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ImpersonateCustomer::make()->record($this->getRecord()),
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
}
