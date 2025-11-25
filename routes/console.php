<?php

use App\Models\CashDrawerLog;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function () {
    CashDrawerLog::where('created_at', '<', now()->subDays(30))->delete();
})->daily()->at('12:00');
