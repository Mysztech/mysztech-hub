<?php

namespace App\Console\Commands;

use App\Jobs\DeleteCompanySalesJob;
use App\Models\Company;
use App\Models\Outlet;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Console\Command;

/**
 * One-off: delete this command and DeleteCompanySalesJob once it has been used.
 */
class DeleteAllSales extends Command
{
    private const CONFIRMATION_PHRASE = 'DELETE ALL SALES';

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sales:delete-all
                            {--company= : Only run for this company ID}
                            {--dry-run : Only count what each company would lose (nothing is deleted or queued)}
                            {--sync : Delete inline instead of queueing one job per company}
                            {--force : Skip the confirmation prompt}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'IRREVERSIBLE: delete every sale (and its items) of every company, one queued job per company';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        // Global scopes are skipped so the list can't be shrunk by an authenticated caller's scope.
        $companies = Company::query()->withoutGlobalScopes();

        if ($this->option('company')) {
            $companies->whereKey($this->option('company'));
        }

        $companyIds = $companies->orderBy('id')->pluck('id');

        if ($companyIds->isEmpty()) {
            $this->info('No companies found.');

            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            $this->countSales($companyIds->all());

            return self::SUCCESS;
        }

        $this->warn("This will permanently delete ALL sales (and their items) for {$companyIds->count()} company(ies).");

        if (! $this->option('force') && $this->ask('Type "'.self::CONFIRMATION_PHRASE.'" to continue') !== self::CONFIRMATION_PHRASE) {
            $this->warn('Aborted.');

            return self::FAILURE;
        }

        foreach ($companyIds as $companyId) {
            $job = new DeleteCompanySalesJob((string) $companyId);

            $this->option('sync') ? dispatch_sync($job) : dispatch($job);

            $this->line("  {$companyId}");
        }

        $this->info($this->option('sync')
            ? "Deleted sales for {$companyIds->count()} company(ies)."
            : "Queued {$companyIds->count()} job(s), one per company. Results are in the log ('Company sales deletion').");

        return self::SUCCESS;
    }

    /**
     * @param  array<int, string>  $companyIds
     */
    private function countSales(array $companyIds): void
    {
        $rows = [];

        foreach ($companyIds as $companyId) {
            $outletIds = Outlet::query()->withoutGlobalScopes()->where('company_id', $companyId)->pluck('id');
            $saleIds = Sale::withoutGlobalScopes()->whereIn('outlet_id', $outletIds)->select('id');

            $rows[] = [
                $companyId,
                $outletIds->count(),
                Sale::withoutGlobalScopes()->whereIn('outlet_id', $outletIds)->count(),
                SaleItem::withoutGlobalScopes()->whereIn('sale_id', $saleIds)->count(),
            ];
        }

        $this->table(['Company', 'Outlets', 'Sales', 'Sale items'], $rows);
        $this->info('=== DRY RUN - nothing was deleted ===');
    }
}
