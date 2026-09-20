<?php

namespace App\Filament\Admin\Resources\Companies\RelationManagers;

use App\Enums\PermissionEnum;
use App\Support\DeletionImpact;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RoleGroupsRelationManager extends RelationManager
{
    protected static string $relationship = 'roleGroups';

    protected static ?string $title = 'Roles';

    public function form(Schema $schema): Schema
    {
        $backOfficePerms = array_filter(PermissionEnum::toArray(), function ($k) {
            return str_contains($k, 'web::');
        }, ARRAY_FILTER_USE_KEY);

        $posPerms = array_filter(PermissionEnum::toArray(), function ($k) {
            return str_contains($k, 'pos::');
        }, ARRAY_FILTER_USE_KEY);

        return $schema
            ->components([
                Section::make()
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')->label('Name')
                            ->placeholder('Ex: Owner')
                            ->required(),
                    ]),

                Grid::make(1)
                    ->columnSpanFull()
                    ->schema([
                        Section::make('Back Office')->schema(array_map(function ($perm) {
                            if ($perm != PermissionEnum::AccessBackOffice()) {
                                return Toggle::make($perm)->label(PermissionEnum::from($perm)->label)
                                    ->disabled(fn ($get) => ! $get(PermissionEnum::AccessBackOffice()));
                            }

                            return Toggle::make($perm)->label(PermissionEnum::from($perm)->label)
                                ->offColor('danger')
                                ->onColor('success')
                                ->live();
                        }, array_keys($backOfficePerms)))
                            ->columnSpan(1),

                        Section::make('POS Device')->schema(array_map(function ($perm) {
                            if ($perm != PermissionEnum::AccessPOS()) {
                                return Toggle::make($perm)->label(PermissionEnum::from($perm)->label)
                                    ->disabled(fn ($get) => ! $get(PermissionEnum::AccessPOS()));
                            }

                            return Toggle::make($perm)->label(PermissionEnum::from($perm)->label)
                                ->offColor('danger')
                                ->onColor('success')
                                ->live();
                        }, array_keys($posPerms)))
                            ->columnSpan(1),
                    ]),

            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->defaultSort('name', 'asc')
            ->columns([
                TextColumn::make('name')->label('Name')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('roles')->label('Access')
                    ->placeholder('None')
                    ->formatStateUsing(function ($state, $record) {
                        $access = [];
                        if (str_contains($state, PermissionEnum::AccessBackOffice())) {
                            $access[] = 'Back Office';
                        }

                        if (str_contains($state, PermissionEnum::AccessPOS())) {
                            $access[] = 'POS Device';
                        }

                        return implode(' & ', $access);
                    }),
                TextColumn::make('staffs_count')->label('Staffs with this role')
                    ->sortable()
                    ->counts('staffs'),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Add role')
                    ->icon('heroicon-o-plus')
                    ->modalHeading('Create Role')
                    ->mutateDataUsing(function ($data) {
                        $data['company_id'] = $this->getOwnerRecord()->id;
                        $perms = array_filter($data, fn ($item) => is_bool($item) && $item == true);
                        $perms = array_keys($perms);
                        $data['roles'] = $perms;

                        return $data;
                    })
                    ->successNotificationTitle('Role created'),
            ])
            ->recordActions([
                EditAction::make()
                    ->mutateRecordDataUsing(function ($data) {
                        foreach ($data['roles'] as $role) {
                            $data[$role] = true;
                        }

                        return $data;
                    })->mutateDataUsing(function (array $data): array {
                        $data['company_id'] = $this->getOwnerRecord()->id;
                        $perms = array_filter($data, fn ($item) => is_bool($item) && $item == true);
                        $perms = array_keys($perms);
                        $data['roles'] = $perms;

                        return $data;
                    })
                    ->successNotificationTitle('Role updated')
                    ->visible(fn ($record) => $record->name != 'Owner'),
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
                    ->visible(fn ($record) => $record->name != 'Owner'),
            ])
            ->toolbarActions([]);
    }
}
