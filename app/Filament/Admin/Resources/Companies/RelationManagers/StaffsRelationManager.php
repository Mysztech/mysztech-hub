<?php

namespace App\Filament\Admin\Resources\Companies\RelationManagers;

use App\Enums\RoleEnum;
use App\Filament\Components\OtpInput;
use App\Models\RoleGroup;
use App\Models\Staff;
use App\Models\User;
use App\Support\DeletionImpact;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;
use STS\FilamentImpersonate\Actions\Impersonate;

class StaffsRelationManager extends RelationManager
{
    protected static string $relationship = 'staffs';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([

                Group::make([
                    TextInput::make('name')
                        ->label('Name')
                        ->placeholder('Ex: John Doe')
                        ->columnSpanFull()
                        ->required(),

                    Grid::make(2)
                        ->columnSpanFull()
                        ->schema([
                            TextInput::make('email')
                                ->placeholder('example@email.com')
                                ->email()
                                ->unique('users', 'email', ignoreRecord: true)
                                ->required(),

                            TextInput::make('phone_no')
                                ->placeholder('Ex: 123456')
                                ->tel(),

                            TextInput::make('password')
                                ->required(fn (string $context): bool => $context === 'create')
                                ->confirmed()
                                ->password()
                                ->placeholder(fn (string $context) => $context === 'create' ? 'Password' : '(Unchanged)')
                                ->dehydrateStateUsing(fn (string $state): string => Hash::make($state))
                                ->dehydrated(fn (?string $state): bool => filled($state))
                                ->revealable(),

                            TextInput::make('password_confirmation')
                                ->dehydrated(false)
                                ->required(fn (string $context): bool => $context === 'create')
                                ->placeholder(fn (string $context) => $context === 'create' ? 'Password Confirmation' : '(Unchanged)')
                                ->password()
                                ->revealable(),

                            Hidden::make('email_verified_at')
                                ->default(now()),
                        ]),

                ])
                    ->columnSpanFull()
                    ->relationship('user'),

                OtpInput::make('pin')
                    ->numberInput(6)
                    ->unique('staff', column: 'pin', ignoreRecord: true, modifyRuleUsing: function ($rule, $get) {
                        return $rule->where('company_id', $get('company_id'));
                    })
                    ->validationMessages([
                        'unique' => 'The pin has already been taken.',
                    ])
                    ->live()
                    ->formatStateUsing(fn ($state, $set) => $set('pin', $state))
                    ->required()
                    ->label('POS Pin'),

                Select::make('role_group_id')
                    ->label('Role')
                    ->required()
                    ->native(false)
                    ->options($this->getOwnerRecord()->roleGroups()->pluck('name', 'id'))
                    ->helperText('Go to Roles tab to add new role'),

                Hidden::make('company_id')
                    ->default($this->getOwnerRecord()->id),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('user.name')
            ->columns([
                TextColumn::make('user.name')
                    ->searchable()
                    ->sortable()
                    ->label('Name'),
                TextColumn::make('user.email')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->label('Email'),
                TextColumn::make('user.phone_no')
                    ->searchable()
                    ->sortable()
                    ->label('Phone No.'),
                TextColumn::make('roleGroup.name')
                    ->sortable()
                    ->label('Role'),
                TextColumn::make('created_at')
                    ->sortable()
                    ->date('d/m/Y')
                    ->label('Created At'),
                TextColumn::make('updated_at')
                    ->sortable()
                    ->date('d/m/Y')
                    ->label('Last Updated'),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make()
                    ->icon('heroicon-o-plus')
                    ->after(function ($data, $record) {
                        $roles = $record->roleGroup->roles;
                        $user = $record->user;
                        $user->syncPermissions($roles);
                        $user->assignRole(RoleEnum::Staff()->label);
                    }),
            ])
            ->recordActions([
                // The row is a Staff, not the authenticatable: sign in as its user on the customer panel's guard.
                Impersonate::make()
                    ->impersonateRecord(fn (Staff $record): ?User => $record->user)
                    ->guard('web')
                    ->redirectTo(fn (): string => Filament::getPanel('customer')->getUrl())
                    ->withoutSpa(),
                EditAction::make()
                    ->after(function ($record, $data) {
                        $roles = RoleGroup::find($data['role_group_id'])->roles;
                        $user = $record->user;
                        $user->syncPermissions($roles);
                    }),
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
                    ->modalHeading(function ($record) {
                        return 'Delete '.$record->user->name.'?';
                    })
                    // ->visible(function ($record) {
                    //     if (
                    //         $record->company()
                    //         ->whereHas('staffs', fn($q) => $q->whereHas('roleGroup', fn($q) => $q->where('name', 'Owner')))->count() == 1
                    //         && $record->roleGroup->name == 'Owner'
                    //     ) {
                    //         return false;
                    //     }
                    //     return true;
                    // })
                    ->after(function ($record) {
                        $record->user->delete();
                    }),
            ])
            ->toolbarActions([]);
    }
}
