<?php

namespace App\Filament\Customer\Pages;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Actions\Action;
use Filament\Schemas\Components\Component;
use App\Filament\Components\OtpInput;
use App\Forms\Components\MessageBanner;
use App\Models\Company;
use App\Models\Staff;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Support\Enums\MaxWidth;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Khsing\World\Models\Country;

class Register extends \Filament\Auth\Pages\Register
{

    public function form(Schema $schema): Schema
    {

        return $schema
            ->components([
                Wizard::make([
                    Step::make('Account Details')
                        ->schema([

                            parent::getNameFormComponent()
                                ->placeholder('Ex: John Doe'),

                            $this->getPasswordFormComponent()
                                ->placeholder('Your password'),
                            $this->getPasswordConfirmationFormComponent()
                                ->placeholder('Repeat your password'),
                            TextInput::make('company_name')
                                ->label('Business Name')
                                ->placeholder('Ex: Mahiran Digital Sdn Bhd')
                                ->required(),
                            Select::make('company_locale')
                                ->label('Country')
                                ->default(87) //MY
                                ->searchable()
                                ->getSearchResultsUsing(fn (string $search): array => Country::where('name', 'ilike', "%{$search}%")->limit(50)->pluck('name', 'id')->toArray())
                                ->getOptionLabelUsing(fn ($value): ?string => Country::find($value)?->name)
                                ->selectablePlaceholder(false)
                                ->required(),
                        ]),
                    Step::make('Verification')
                        ->schema([
                            MessageBanner::make('otp_status')
                                ->style(fn ($get) => 'info')
                                ->content("Otp status goes here..")
                                ->hiddenLabel(),

                            TextInput::make('phone_no')
                                ->label('Phone No')
                                ->placeholder('Ex: 0123456789')
                                ->tel()
                                ->required(),
                            parent::getEmailFormComponent()
                                ->placeholder('Ex: example@email.com')
                                ->suffixAction(
                                    Action::make('sendVerificationEmail')
                                        ->icon('heroicon-o-paper-airplane')
                                        ->action(function ($state) {
                                            //send otp via email here...
                                        })
                                ),

                            OtpInput::make('otp')
                                ->numberInput(6)
                                ->live()
                                ->required()
                                ->afterStateUpdated(function (string $state) {
                                    // Validate OTP
                                })
                                ->label('Otp'),
                        ]),

                ])->submitAction(new HtmlString(Blade::render(<<<BLADE
                <x-filament::button
                    type="submit"
                    size="sm"
                >
                    Submit
                </x-filament::button>
            BLADE))),

            ]);
    }

    protected function getFormActions(): array
    {
        return [];
    }

    protected function getPasswordFormComponent(): Component
    {
        return parent::getPasswordFormComponent()
            ->revealable(false);
    }
    protected function getPasswordConfirmationFormComponent(): Component
    {
        return parent::getPasswordConfirmationFormComponent()
            ->revealable(false);
    }

    protected function handleRegistration(array $data): Model
    {
        //create user
        $user = $this->getUserModel()::create($data);
        $user->assignRole('admin');

        //create company
        $licenseKey = "12345-12345-12345-12345";
        $company = Company::create([
            'name' => $data['company_name'],
            'locale' => Country::find($data['company_locale'])->code,
            'license_key' => $licenseKey,
            'world_country_id' => $data['company_locale'],
        ]);

        //create staff
        Staff::create(['user_id' => $user->id, 'company_id' => $company->id]);
        return $user;
    }
}