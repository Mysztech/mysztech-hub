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

// Prune pusher trigger logs older than 2 days (daily at 1:15 AM)
Schedule::command('pusher-trigger-logs:prune')->daily()->at('01:15');

// Prune pending change traces past data-sync.change_trace.retention_days (daily at 1:30 AM)
Schedule::command('pending-change-traces:prune')->daily()->at('01:30');

// Cleanup orphaned predefined order data
Schedule::command('sales:cleanup-orphaned-predefined-orders')->daily()->at('02:00');

Schedule::command('sales:cleanup-orphaned-predefined-orders')->daily()->at('07:00');

Schedule::command('sales:cleanup-orphaned-predefined-orders')->daily()->at('09:00');

Schedule::command('sales:cleanup-orphaned-predefined-orders')->daily()->at('12:00');

Schedule::command('sales:cleanup-orphaned-predefined-orders')->daily()->at('17:00');

Schedule::command('sales:cleanup-orphaned-predefined-orders')->daily()->at('21:00');

Schedule::command('sales:cleanup-orphaned-predefined-orders')->daily()->at('23:00');

// Cleanup print receipt cache for shifts that are already closed
Schedule::command('print-receipt-cache:cleanup-closed-shifts')->daily()->at('02:30');

Schedule::command('print-receipt-cache:cleanup-closed-shifts')->daily()->at('07:30');

Schedule::command('print-receipt-cache:cleanup-closed-shifts')->daily()->at('09:30');

Schedule::command('print-receipt-cache:cleanup-closed-shifts')->daily()->at('12:30');

Schedule::command('print-receipt-cache:cleanup-closed-shifts')->daily()->at('17:30');

Schedule::command('print-receipt-cache:cleanup-closed-shifts')->daily()->at('21:30');

Schedule::command('print-receipt-cache:cleanup-closed-shifts')->daily()->at('23:30');

// Check for access control expiry and notify users (daily at 00:00)
Schedule::command('app:check-access-control-expiry')->daily()->at('00:00');

// Recalculate the latest 1000 inventory quantities twice a day (00:15 and 12:15)
Schedule::command('inventory:recalculate-quantities --fix-transactions')->twiceDailyAt(0, 12, 15);
