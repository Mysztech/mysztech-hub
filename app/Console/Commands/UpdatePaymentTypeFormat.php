<?php

namespace App\Console\Commands;

use App\Models\Shift;
use Illuminate\Console\Command;

class UpdatePaymentTypeFormat extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'shifts:update-payment-type-format {--dry-run : Run without making changes}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update payment_type format in sales_summary_json from old format to new format';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $isDryRun = $this->option('dry-run');

        if ($isDryRun) {
            $this->info('🔍 DRY RUN MODE - No changes will be made');
            $this->info('   (Will show up to 3 transformation examples)');
            $this->newLine();
        }

        $this->info('📊 Fetching shifts with sales_summary_json...');

        // Get all shifts that have sales_summary_json
        $shifts = Shift::whereNotNull('sales_summary_json')->get();

        if ($shifts->isEmpty()) {
            $this->info('No shifts found with sales_summary_json.');
            return Command::SUCCESS;
        }

        $this->info("Found {$shifts->count()} shifts to process.");
        $this->newLine();

        $updatedCount = 0;
        $skippedCount = 0;
        $errorCount = 0;
        $examplesShown = 0;
        $maxExamples = 3;

        $progressBar = $this->output->createProgressBar($shifts->count());
        $progressBar->start();

        foreach ($shifts as $shift) {
            try {
                $salesSummary = $shift->sales_summary_json;

                // Check if payment_type key exists
                if (!isset($salesSummary['payment_type']) || !is_array($salesSummary['payment_type'])) {
                    $skippedCount++;
                    $progressBar->advance();
                    continue;
                }

                $paymentTypes = $salesSummary['payment_type'];

                // Check if already in new format
                if ($this->isNewFormat($paymentTypes)) {
                    $skippedCount++;
                    $progressBar->advance();
                    continue;
                }

                // Check if in old format
                if (!$this->isOldFormat($paymentTypes)) {
                    $skippedCount++;
                    $progressBar->advance();
                    continue;
                }

                // Transform to new format
                $newPaymentTypes = $this->transformToNewFormat($paymentTypes);

                // Show examples during dry-run
                if ($isDryRun && $examplesShown < $maxExamples) {
                    $progressBar->clear();
                    $this->newLine();
                    $exampleNum = $examplesShown + 1;
                    $this->info("Example #{$exampleNum} - Shift ID: {$shift->id}");
                    $this->line('BEFORE:');
                    $this->line(json_encode($paymentTypes, JSON_PRETTY_PRINT));
                    $this->line('AFTER:');
                    $this->line(json_encode($newPaymentTypes, JSON_PRETTY_PRINT));
                    $this->newLine();
                    $examplesShown++;
                    $progressBar->display();
                }

                // Update the sales_summary_json
                $salesSummary['payment_type'] = $newPaymentTypes;

                if (!$isDryRun) {
                    $shift->sales_summary_json = $salesSummary;
                    $shift->save();
                }

                $updatedCount++;
            } catch (\Exception $e) {
                $errorCount++;
                $this->newLine();
                $this->error("Error processing shift ID {$shift->id}: {$e->getMessage()}");
            }

            $progressBar->advance();
        }

        $progressBar->finish();
        $this->newLine(2);

        // Summary
        $this->info('=== Summary ===');
        $this->info("Total shifts processed: {$shifts->count()}");
        $this->info("✅ Updated: {$updatedCount}");
        $this->info("⏭️  Skipped (already in new format or no payment_type): {$skippedCount}");

        if ($errorCount > 0) {
            $this->error("❌ Errors: {$errorCount}");
        }

        if ($isDryRun && $updatedCount > 0) {
            $this->newLine();
            $this->info("Showed {$examplesShown} example transformation(s) above.");
            $this->warn("This was a dry run. Run without --dry-run to apply changes.");
        }

        return Command::SUCCESS;
    }

    /**
     * Check if payment_type is in old format
     * Old format: [{"Cash": 0}, {"QR Pay": 0}]
     */
    private function isOldFormat(array $paymentTypes): bool
    {
        if (empty($paymentTypes)) {
            return false;
        }

        // Check first element
        $firstElement = $paymentTypes[0];

        if (!is_array($firstElement)) {
            return false;
        }

        // Old format has payment type name as key with amount as value
        // e.g., {"Cash": 0}
        foreach ($firstElement as $key => $value) {
            return is_string($key) &&
                !in_array($key, ['amount', 'paymentTypeName']) &&
                (is_numeric($value) || is_null($value));
        }

        return false;
    }

    /**
     * Check if payment_type is in new format
     * New format: [{"amount": 10.46, "paymentTypeName": "Cash"}]
     */
    private function isNewFormat(array $paymentTypes): bool
    {
        if (empty($paymentTypes)) {
            return false;
        }

        // Check first element
        $firstElement = $paymentTypes[0];

        if (!is_array($firstElement)) {
            return false;
        }

        return isset($firstElement['amount']) && isset($firstElement['paymentTypeName']);
    }

    /**
     * Transform payment_type from old format to new format
     */
    private function transformToNewFormat(array $oldPaymentTypes): array
    {
        $newPaymentTypes = [];

        foreach ($oldPaymentTypes as $paymentType) {
            if (!is_array($paymentType)) {
                continue;
            }

            // Extract payment type name and amount from old format
            foreach ($paymentType as $name => $amount) {
                $newPaymentTypes[] = [
                    'amount' => $amount ?? 0,
                    'paymentTypeName' => $name,
                ];
            }
        }

        return $newPaymentTypes;
    }
}
