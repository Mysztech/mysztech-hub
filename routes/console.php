<?php

use App\Models\CashDrawerLog;
use App\Models\DeletedSaleItem;
use Illuminate\Support\Facades\Schedule;

Schedule::call(function () {
    CashDrawerLog::where('created_at', '<', now()->subDays(90))->delete();
})->daily()->at('12:00');

Schedule::call(function () {
    DeletedSaleItem::where('created_at', '<', now()->subDays(90))->delete();
})->daily()->at('12:30');

// Prune deleted pivot records older than 1 months (daily at 1:00 AM)
Schedule::command('deleted-pivots:prune')->daily()->at('01:00');

// Cleanup orphaned predefined order data (daily at 2:00 AM)
Schedule::command('sales:cleanup-orphaned-predefined-orders')->daily()->at('02:00');

// Cleanup print receipt cache for shifts that are already closed (daily at 2:30 AM)
Schedule::command('print-receipt-cache:cleanup-closed-shifts')->daily()->at('00:30');

Schedule::command('print-receipt-cache:cleanup-closed-shifts')->daily()->at('06:30');

Schedule::command('print-receipt-cache:cleanup-closed-shifts')->daily()->at('12:30');

Schedule::command('print-receipt-cache:cleanup-closed-shifts')->daily()->at('18:30');

Schedule::command('app:check-access-control-expiry')->daily()->at('00:00');

// Schedule::command('inventory:recalculate-quantities --fix-transactions')->daily()->at('00:15');

// Schedule::command('inventory:recalculate-quantities --fix-transactions')->daily()->at('06:15');

// Schedule::command('inventory:recalculate-quantities --fix-transactions')->daily()->at('12:15');

// Schedule::command('inventory:recalculate-quantities --fix-transactions')->daily()->at('18:15');
