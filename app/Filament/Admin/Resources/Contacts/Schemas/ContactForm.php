<?php

namespace App\Filament\Admin\Resources\Contacts\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ContactForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Contact Information')
                    ->schema([
                        TextInput::make('name')
                            ->required(),

                        TextInput::make('email')
                            ->email()
                            ->required(),

                        TextInput::make('phone'),

                        TextInput::make('company'),
                    ]),

                Section::make('Message')
                    ->schema([
                        TextInput::make('subject')
                            ->required(),

                        Textarea::make('message')
                            ->required()
                            ->rows(8),
                    ]),

                Section::make('Status')
                    ->schema([
                        Toggle::make('is_read')
                            ->label('Mark as Read'),
                    ]),
            ]);
    }
}
