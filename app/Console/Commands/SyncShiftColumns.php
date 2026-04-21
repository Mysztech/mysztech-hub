<?php

namespace App\Console\Commands;

use App\Models\Shift;
use Illuminate\Console\Command;

class SyncShiftColumns extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'shift:sync-columns 
                          {--dry-run : Only check for mismatches without updating}
                          {--id= : Sync only a specific shift by ID}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync shift column values with sales_summary_json data';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $checkOnly = $this->option('dry-run');
        $shiftId = $this->option('id');

        $this->info('Starting shift columns sync...');
        $this->newLine();

        // Get shifts query
        $query = Shift::query()->whereNotNull('sales_summary_json');

        if ($shiftId) {
            $query->where('id', $shiftId);
        }

        $shifts = $query->get();

        if ($shifts->isEmpty()) {
            $this->warn('No shifts found with sales_summary_json data.');
            return Command::SUCCESS;
        }

        $this->info("Checking {$shifts->count()} shift(s)...");
        $this->newLine();

        $mismatches = [];
        $updateCount = 0;

        foreach ($shifts as $shift) {
            $json = $shift->sales_summary_json;

            if (!is_array($json)) {
                $this->warn("Shift ID {$shift->id}: sales_summary_json is not an array. Skipping...");
                continue;
            }

            $shiftMismatches = [];

            // Define the columns to sync from JSON (round to 2 decimal places)
            $columnsToSync = [
                'cash_payments' => $this->roundToTwoDecimals($json['cash_payments'] ?? null),
                'cash_refunds' => $this->roundToTwoDecimals($json['cash_refunds'] ?? null),
                'expected_cash' => $this->roundToTwoDecimals($json['expected_cash'] ?? null),
            ];

            foreach ($columnsToSync as $column => $jsonValue) {
                $currentValue = $shift->$column;

                // Compare values (handle null and numeric comparison)
                if ($this->valuesAreDifferent($currentValue, $jsonValue)) {
                    $shiftMismatches[$column] = [
                        'current' => $currentValue,
                        'json' => $jsonValue,
                    ];
                }
            }

            if (!empty($shiftMismatches)) {
                $mismatches[$shift->id] = $shiftMismatches;

                // Display mismatch details
                $this->warn("Shift ID: {$shift->id}");
                foreach ($shiftMismatches as $column => $values) {
                    $this->line("  - {$column}: DB={$values['current']} vs JSON={$values['json']}");
                }
                $this->newLine();

                // Update if not in check-only mode
                if (!$checkOnly) {
                    foreach ($columnsToSync as $column => $jsonValue) {
                        $shift->$column = $jsonValue;
                    }

                    if ($shift->save()) {
                        $this->info("  ✓ Updated shift ID: {$shift->id}");
                        $updateCount++;
                    } else {
                        $this->error("  ✗ Failed to update shift ID: {$shift->id}");
                    }
                    $this->newLine();
                }
            }
        }

        // Summary
        $this->newLine();
        if (empty($mismatches)) {
            $this->info('✓ All shift columns are in sync with JSON data!');
        } else {
            $mismatchCount = count($mismatches);

            if ($checkOnly) {
                $this->warn("Found {$mismatchCount} shift(s) with mismatched data.");
                $this->info("Run without --dry-run option to update them.");
            } else {
                $this->info("Updated {$updateCount} shift(s) successfully.");
            }
        }

        return Command::SUCCESS;
    }

    /**
     * Round numeric value to 2 decimal places
     */
    private function roundToTwoDecimals($value)
    {
        if ($value === null) {
            return null;
        }

        if (!is_numeric($value)) {
            return $value;
        }

        return round((float)$value, 2);
    }

    /**
     * Check if two values are considered different
     */
    private function valuesAreDifferent($value1, $value2): bool
    {
        // Handle null comparisons
        if ($value1 === null && $value2 === null) {
            return false;
        }

        if ($value1 === null || $value2 === null) {
            return true;
        }

        // Compare as floats for numeric values (to handle string vs numeric comparisons)
        if (is_numeric($value1) && is_numeric($value2)) {
            return abs((float)$value1 - (float)$value2) > 0.0001; // Allow tiny floating point differences
        }

        // Strict comparison for other types
        return $value1 !== $value2;
    }
}
