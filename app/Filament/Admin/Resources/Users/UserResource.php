<?php

namespace App\Filament\Admin\Resources\Users;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Actions\EditAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use App\Filament\Admin\Resources\Users\Pages\ListUsers;
use App\Filament\Admin\Resources\Users\Pages\CreateUser;
use App\Filament\Admin\Resources\Users\Pages\EditUser;
use App\Filament\Admin\Resources\UserResource\Pages;
use App\Filament\Admin\Resources\UserResource\RelationManagers;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Auth;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-user-group';

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        // If user has global_access permission, return all users
        if (Auth::user()?->hasDirectPermission('global_access')) {
            return $query;
        }

        // Otherwise, only show users whose company was registered by the logged in user
        return $query->whereHas('staff.company', function (Builder $q) {
            $q->where('registered_by', Auth::id());
        });
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([

                Section::make('User Details')
                    ->schema([
                        TextInput::make('name')
                            ->required(),

                        TextInput::make('email')
                            ->email()
                            ->unique('users', 'email', ignoreRecord: true)
                            ->required(),

                        TextInput::make('phone_no')
                            ->tel(),
                    ]),

                Section::make('Company Details')
                    ->schema([
                        Grid::make(2)
                            ->relationship('staff')
                            ->schema([
                                Group::make([
                                    TextInput::make('name')
                                        ->label('Company')
                                        ->disabled(),
                                ])
                                    ->relationship('company'),

                                Group::make([
                                    TextInput::make('name')
                                        ->label('Role')
                                        ->disabled(),
                                ])
                                    ->relationship('roleGroup')
                            ])

                    ]),

            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('email')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('phone_no')
                    ->searchable(),

                TextColumn::make('staff.company.name')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('created_at')
                    ->date('d/m/Y'),
            ])
            ->filters([
                SelectFilter::make('company')
                    ->native(false)
                    ->searchable()
                    ->preload()
                    ->relationship('staff.company', 'name'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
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
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
