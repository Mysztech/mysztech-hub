<?php

namespace App\Filament\Customer\Resources\Staff;

use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use App\Enums\SystemRoleEnum;
use App\Filament\Components\OtpInput as ComponentsOtpInput;
use App\Filament\Customer\Resources\Staff\Pages\CreateStaff;
use App\Filament\Customer\Resources\Staff\Pages\EditStaff;
use App\Filament\Customer\Resources\Staff\Pages\ListStaff;
use App\Models\Outlet;
use App\Models\PosDevice;
use App\Models\RoleGroup;
use App\Models\Staff;
use App\Models\StaffSession;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

class StaffResource extends Resource
{
    protected static ?string $model = Staff::class;

    // protected static ?string $modelLabel = 'Staffs';

    protected static string|\UnitEnum|null $navigationGroup = 'Employee';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('role_group_id')
                            ->label('Role')
                            ->relationship('roleGroup', 'name')
                            ->required()
                            ->placeholder('Choose Role')
                            ->disabled(function ($context, $record) {
                                if ($context == 'create') {
                                    return false;
                                }

                                // allow edit role only if there are more than one owner in the company
                                if ($context == 'edit' && $record->roleGroup->name == SystemRoleEnum::Owner()->label) {
                                    $company = $record->company;
                                    $ownerCount = $company->staffs()->whereHas('roleGroup', fn($q) => $q->where('name', SystemRoleEnum::Owner()->label))->count();
                                    if ($ownerCount <= 1) {
                                        return true;
                                    }
                                }

                                // if staff has shift then disable role change
                                if ($context == 'edit' && $record->currentShift()->exists()) {
                                    return true;
                                }
                            })
                            ->live()
                            ->hintIcon(function ($record, $context) {
                                if ($context == 'create') {
                                    return null;
                                }

                                // tell user that they cannot change role because of current shift
                                if ($record->roleGroup->name != SystemRoleEnum::Owner()->label && $record->currentShift()->exists()) {
                                    return 'heroicon-m-question-mark-circle';
                                }
                            }, tooltip: 'This staff currently has an active shift. Please end their current shift before changing their role.')
                            ->native(false),

                        ComponentsOtpInput::make('pin')
                            ->numberInput(6)
                            ->rules([
                                function ($record) {
                                    return function (string $attribute, $value, $fail) use ($record) {

                                        $ignoreId = $record?->id;

                                        $exists = Staff::where('pin', $value)
                                            ->where('company_id', Auth::user()->staff->company_id)
                                            ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
                                            ->exists();

                                        if ($exists) {
                                            $fail('This pin has already been taken.');
                                        }
                                    };
                                },
                            ])
                            ->validationMessages([
                                'unique' => 'The pin has already been taken.',
                            ])
                            ->text()
                            ->live()
                            ->visible(function (Get $get) {
                                // Get role group id
                                $roleGroupId = $get('role_group_id');
                                // Check if role group id is not null
                                if ($roleGroupId != null) {
                                    // Get role group
                                    $roleGroup = RoleGroup::find($roleGroupId);

                                    // Check if has permission to access POS
                                    if (in_array(PermissionEnum::AccessPOS()->value, $roleGroup->roles)) {
                                        return true;
                                    }
                                }

                                return false;
                            })
                            ->required()
                            ->label('POS Pin'),

                        Group::make()
                            ->columnSpanFull()
                            ->columns(4)
                            ->schema([
                                TextInput::make('user.name')
                                    ->required()
                                    ->placeholder('Ex: John Doe')
                                    ->columnSpan(2),
                                TextInput::make('user.email')
                                    ->email()
                                    ->unique(column: 'email', table: 'users', ignorable: fn($record, $operation) => $operation == 'edit' ? User::find($record['user_id']) : null)
                                    ->placeholder('Ex: email@example.com')
                                    ->columnSpan(2),
                                TextInput::make('user.phone_no')
                                    ->placeholder('Ex: 0123456789')
                                    ->columnSpan(2),
                                TextInput::make('user.password')
                                    ->dehydrated(fn(?string $state): bool => filled($state))
                                    ->required(fn(string $operation): bool => $operation === 'create')
                                    ->password()
                                    ->revealable()
                                    ->confirmed()
                                    ->columnSpan(1)
                                    ->visible(function (Get $get) {
                                        // Get role group id
                                        $roleGroupId = $get('role_group_id');
                                        // Check if role group id is not null
                                        if ($roleGroupId != null) {
                                            // Get role group
                                            $roleGroup = RoleGroup::find($roleGroupId);

                                            // Check if has permission to access POS
                                            if (in_array(PermissionEnum::AccessBackOffice()->value, $roleGroup->roles)) {
                                                return true;
                                            }
                                        }

                                        return false;
                                    })
                                    ->placeholder('Password'),

                                TextInput::make('user.password_confirmation')
                                    ->dehydrated(fn(?string $state): bool => filled($state))
                                    ->required(fn(string $operation): bool => $operation === 'create')
                                    ->visible(function (Get $get) {
                                        // Get role group id
                                        $roleGroupId = $get('role_group_id');
                                        // Check if role group id is not null
                                        if ($roleGroupId != null) {
                                            // Get role group
                                            $roleGroup = RoleGroup::find($roleGroupId);

                                            // Check if has permission to access POS
                                            if (in_array(PermissionEnum::AccessBackOffice()->value, $roleGroup->roles)) {
                                                return true;
                                            }
                                        }

                                        return false;
                                    })
                                    ->password()
                                    ->revealable()
                                    ->columnSpan(1)
                                    ->placeholder('Confirm password'),
                            ]),

                    ]),

                Section::make('Outlets')
                    ->icon('fas-store')
                    ->columnSpanFull()
                    ->schema([
                        CheckboxList::make('outlets')
                            ->columnSpanFull()
                            ->gridDirection('row')
                            ->columns(4)
                            ->searchable()
                            ->hiddenLabel()
                            ->relationship(titleAttribute: 'name')
                            ->selectAllAction(
                                fn(Action $action) => $action->label('Select all outlets'),
                            )
                            ->bulkToggleable(),

                        Placeholder::make('outlet_status')
                            ->hiddenLabel()
                            ->hidden(Outlet::count() > 0)
                            ->content(new HtmlString('
                                <div class="flex flex-col justify-center items-center">
                                    <h1 class="text-md font-bold text-gray-500">No outlet yet</h1>
                                    <p class="text-gray-300">To create an outlet, go to Outlet > Outlets<p/>
                                </div>
                            ')),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('no')
                    ->rowIndex(),

                TextColumn::make('user.name')
                    ->label('Name')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('user.email')
                    ->label('Email')
                    ->copyable()
                    ->sortable()
                    ->searchable(),

                TextColumn::make('user.phone_no')
                    ->label('Phone No')
                    ->copyable()
                    ->placeholder('N/A')
                    ->searchable(),

                TextColumn::make('roleGroup.name')
                    ->label('Role')
                    ->placeholder('N/A')
                    ->formatStateUsing(fn(string $state): string => __(ucwords($state)))
                    ->badge(),

                TextColumn::make('currentShift.pos_device_name')
                    ->label('Current Shift')
                    ->placeholder('No active shift')
                    ->badge()
                    ->color('success'),

            ])
            ->filters([
                SelectFilter::make('role_group')
                    ->label('Role')
                    ->relationship('roleGroup', 'name', fn(Builder $query) => $query->where('name', '!=', RoleEnum::SuperAdmin()->label))
                    ->preload()
                    ->native(false)
                    ->getOptionLabelFromRecordUsing(fn(Model $record) => ucwords($record->name)),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('remove_shift')
                    ->label('Remove Shift')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn(Staff $record) => $record->current_shift_id !== null)
                    ->action(function (Staff $record) {
                        DB::transaction(function () use ($record): void {
                            $staff = Staff::query()->whereKey($record->getKey())->lockForUpdate()->firstOrFail();
                            $shift = $staff->currentShift;

                            $staff->update(['current_shift_id' => null]);

                            if (! $shift?->pos_device_id) {
                                return;
                            }

                            $sessions = StaffSession::query()
                                ->active()
                                ->where('staff_id', $staff->id)
                                ->where('pos_device_id', $shift->pos_device_id)
                                ->lockForUpdate()
                                ->get();

                            $sessions->each(fn(StaffSession $session) => $session->forceFill(['released_at' => now()])->save());

                            PersonalAccessToken::query()
                                ->whereIn('id', $sessions->pluck('personal_access_token_id')->filter())
                                ->update(['expires_at' => now()]);

                            PosDevice::query()
                                ->whereKey($shift->pos_device_id)
                                ->lockForUpdate()
                                ->first()
                                ?->update(['is_active' => false]);
                        });

                        Notification::make()
                            ->title('Shift, POS session, and device released successfully')
                            ->success()
                            ->send();
                    })
                    ->requiresConfirmation()
                    ->modalHeading('Remove Current Shift')
                    ->modalDescription('Are you sure you want to remove the current shift for this staff member?')
                    ->modalSubmitActionLabel('Yes, Remove Shift'),
            ])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStaff::route('/'),
            'create' => CreateStaff::route('/create'),
            'edit' => EditStaff::route('/{record}/edit'),
        ];
    }
}
