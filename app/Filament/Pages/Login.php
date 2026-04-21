<?php

namespace App\Filament\Pages;

use Illuminate\Contracts\Support\Htmlable;

class Login extends \Filament\Auth\Pages\Login
{
    public function getHeading(): string|Htmlable
    {
        return '';
    }
}
