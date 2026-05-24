<?php

namespace App\Filament\Pages;

use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Facades\Filament;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;

class Login extends \Filament\Auth\Pages\Login
{
    public function getHeading(): string|Htmlable
    {
        return '';
    }

    public function authenticate(): ?LoginResponse
    {
        // dd("hello");
        try {
            $this->rateLimit(5);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return null;
        }

        $data = $this->form->getState();

        /** @var \Illuminate\Auth\SessionGuard $authGuard */
        $authGuard = Filament::auth();

        $authProvider = $authGuard->getProvider();
        $credentials = $this->getCredentialsFromFormData($data);

        $user = $authProvider->retrieveByCredentials($credentials);

        if ((! $user) || (! $authProvider->validateCredentials($user, $credentials))) {
            $this->throwFailureValidationException();
        }

        // Check if user's company is banned
        if ($user->staff?->company?->accessControl?->is_banned) {
            Notification::make()
                ->title(__('auth.company_banned'))
                ->danger()
                ->send();

            return null;
        }

        // Check if access control is active and expired
        $accessControl = $user->staff?->company?->accessControl;
        if ($accessControl?->is_active && $accessControl?->end_date?->isPast()) {
            Notification::make()
                ->title(__('auth.access_expired'))
                ->danger()
                ->send();

            return null;
        }

        $authGuard->login($user, $data['remember'] ?? false);

        session()->regenerate();

        return app(LoginResponse::class);
    }
}
