<?php

namespace App\Providers;

use App\Services\ErrorLogRecorder;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Mirrors every server-side error into the error_logs table for the admin
 * panel. See ErrorLogRecorder.
 */
class ErrorLogServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Event::listen(MessageLogged::class, [ErrorLogRecorder::class, 'handle']);
    }
}
