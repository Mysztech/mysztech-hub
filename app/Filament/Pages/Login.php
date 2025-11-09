<?php

namespace App\Filament\Pages;

use DiogoGPinto\AuthUIEnhancer\Pages\Auth\Concerns\HasCustomLayout;
use Illuminate\Contracts\Support\Htmlable;

class Login extends \Filament\Auth\Pages\Login
{
    use HasCustomLayout;

    public function getHeading(): string|Htmlable
    {
        return '';
    }
}
