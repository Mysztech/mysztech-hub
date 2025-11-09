<?php

namespace App\Filament\Customer\Resources\RoleGroups;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Actions\EditAction;
use App\Filament\Customer\Resources\RoleGroups\Pages\ListRoleGroups;
use App\Filament\Customer\Resources\RoleGroups\Pages\CreateRoleGroup;
use App\Filament\Customer\Resources\RoleGroups\Pages\EditRoleGroup;
use App\Enums\PermissionEnum;
use App\Enums\SystemRoleEnum;
use App\Filament\Customer\Resources\RoleGroupResource\Pages;
use App\Filament\Customer\Resources\RoleGroupResource\RelationManagers;
use App\Models\Outlet;
use App\Models\RoleGroup;
use Filament\Forms;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Placeholder;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\Summarizers\Count;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\HtmlString;
use Closure;
use Filament\Forms\Set;

class RoleGroupResource extends Resource
{
    protected static ?string $model = RoleGroup::class;
    protected static ?string $modelLabel = "Role";
    protected static string | \UnitEnum | null $navigationGroup = 'Employee';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-key';

    public static function form(Schema $schema): Schema
    {
        $backOfficePerms = array_filter(PermissionEnum::toArray(), function ($k) {
            return str_contains($k, 'web::');
        }, ARRAY_FILTER_USE_KEY);

        // dd($backOfficePerms);

        $posPerms = array_filter(PermissionEnum::toArray(), function ($k) {
            return str_contains($k, 'pos::');
        }, ARRAY_FILTER_USE_KEY);

        // dd($backOfficePerms, $posPerms);

        return $schema
            ->components([
                Section::make()->schema([
                    TextInput::make('name')->label('Name')
                        ->placeholder('Ex: Staff')
                        ->disabled(function ($state, $context) {
                            if ($context == 'edit' && $state == SystemRoleEnum::Owner()->label) {
                                return true;
                            }
                        })
                        ->required()
                        ->rules([
                            fn($set): Closure => function (string $attribute, $value, Closure $fail) use ($set) {
                                if (strtolower($value) === strtolower(SystemRoleEnum::Owner()->label)) {
                                    $set('name', '');
                                    $fail("Owner is reserved for the system. Please choose another name.");
                                }
                            },
                        ]),
                ]),

                Section::make('Back Office')->schema(array_map(function ($perm) {
                    if ($perm != PermissionEnum::AccessBackOffice()) {
                        return Toggle::make($perm)->label(PermissionEnum::from($perm)->label)
                            ->disabled(fn($get) => !$get(PermissionEnum::AccessBackOffice()));
                    }
                    return Toggle::make($perm)->label(PermissionEnum::from($perm)->label)
                        ->offColor('danger')
                        ->onColor('success')
                        ->live();
                }, array_keys($backOfficePerms)))
                    //disable perms edit if owner
                    ->disabled(function ($get, $context) {
                        if ($context == 'edit' && $get('name') == SystemRoleEnum::Owner()->label) {
                            return true;
                        }
                    })
                    ->columnSpan(1),


                Section::make('POS Device')->schema(array_map(function ($perm) {
                    if ($perm != PermissionEnum::AccessPOS()) {
                        return Toggle::make($perm)->label(PermissionEnum::from($perm)->label)
                            ->disabled(fn($get) => !$get(PermissionEnum::AccessPOS()));
                    }
                    return Toggle::make($perm)->label(PermissionEnum::from($perm)->label)
                        ->offColor('danger')
                        ->onColor('success')
                        ->live();
                }, array_keys($posPerms)))
                    //disable perms edit if owner
                    ->disabled(function ($get, $context) {
                        if ($context == 'edit' && $get('name') == SystemRoleEnum::Owner()->label) {
                            return true;
                        }
                    })
                    ->columnSpan(1),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name', 'asc')
            ->columns([
                TextColumn::make('name')->label('Name')->searchable(),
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
                TextColumn::make('staffs_count')->label('Staffs')->counts('staffs')
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make()
                    //owner can only view
                    ->label(function ($record) {
                        return  $record->name == SystemRoleEnum::Owner()->label ? 'View' : null;
                    })
                    ->icon(function ($record) {
                        if ($record->name == SystemRoleEnum::Owner()->label) {
                            return 'heroicon-s-eye';
                        } else {
                            return 'heroicon-s-pencil-square';
                        }
                    }),
            ])
            ->toolbarActions([
                // Tables\Actions\BulkActionGroup::make([
                //     Tables\Actions\DeleteBulkAction::make(),
                // ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRoleGroups::route('/'),
            'create' => CreateRoleGroup::route('/create'),
            'edit' => EditRoleGroup::route('/{record}/edit'),
        ];
    }
}
