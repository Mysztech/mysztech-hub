<?php

namespace App\Jobs;

use App\Models\Outlet;
use App\Models\Sale;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * One-off: deletes every sale (and its items) of one company. Queued per company by
 * sales:delete-all. Delete this with that command once it has been used.
 */
class DeleteCompanySalesJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue;

    public int $timeout = 1800;

    // The deletion is irreversible; never retry a run that may have half-finished.
    public int $tries = 1;

    public function __construct(protected string $companyId) {}

    public function uniqueId(): string
    {
        return $this->companyId;
    }

    public function uniqueFor(): int
    {
        return 1800;
    }

    public function handle(): void
    {
        $outletIds = Outlet::query()->withoutGlobalScopes()->where('company_id', $this->companyId)->pluck('id');

        $sales = 0;
        $saleItems = 0;

        foreach ($outletIds as $outletId) {
            // Nothing cascades from sales to their items (no foreign key), so
            // deleteAllForOutlet() removes the items with them, in one transaction.
            $deleted = DB::transaction(fn (): array => Sale::deleteAllForOutlet((string) $outletId));

            $sales += $deleted['sales'];
            $saleItems += $deleted['sale_items'];
        }

        Log::info('Company sales deletion finished', [
            'company_id' => $this->companyId,
            'outlets' => $outletIds->count(),
            'sales' => $sales,
            'sale_items' => $saleItems,
        ]);
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Company sales deletion failed', [
            'company_id' => $this->companyId,
            'error' => $exception->getMessage(),
        ]);

        report($exception);
    }
}
