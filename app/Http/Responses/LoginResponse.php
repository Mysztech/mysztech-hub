<?php

namespace App\Http\Responses;

use App\Filament\Resources\OrderResource;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;

class LoginResponse extends \Filament\Auth\Http\Responses\LoginResponse
{
    //to customize redirect after sign up

    public function toResponse($request): RedirectResponse|Redirector
    {
        // You can use the Filament facade to get the current panel and check the ID
        if (Filament::getCurrentOrDefaultPanel()->getId() === 'admin') {
            return parent::toResponse($request);
        }

        // if (Filament::getCurrentOrDefaultPanel()->getId() === 'customer') {
        return redirect()->to(route('filament.customer.auth.login'));
        // }
    }
}
