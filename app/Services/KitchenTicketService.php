<?php

namespace App\Services;

use App\Events\KitchenTicketChanged;
use App\Models\DepartmentPrinter;
use App\Models\Item;
use App\Models\KitchenDisplay;
use App\Models\KitchenTicket;
use App\Models\Sale;
use Illuminate\Support\Facades\DB;

/** Builds immutable ticket revisions from POS sales without coupling KDS to printer retries. */
class KitchenTicketService
{
    public function syncSale(Sale $sale): void
    {
        // Observers can receive a Sale instance whose relation was loaded before the
        // last item write. Reload so a ticket revision always reflects committed items.
        $sale->load(['saleItems', 'orderOption']);
        $itemNames = Item::withoutGlobalScopes()->whereIn('id', $sale->saleItems->pluck('item_id')->filter())
            ->pluck('name', 'id');
        $displays = KitchenDisplay::query()
            ->where('outlet_id', $sale->outlet_id)
            ->where('pairing_status', 'paired')
            ->where('is_enabled', true)
            ->get();

        foreach ($displays as $display) {
            $departments = DepartmentPrinter::query()
                ->whereIn('id', $display->department_ids ?: [])
                ->get();

            foreach ($departments as $department) {
                $categoryIds = $department->categories ?: [];
                $items = $sale->saleItems
                    ->whereIn('category_id', $categoryIds)
                    ->filter(fn ($item) => ! $item->is_voided)
                    ->values();

                if ($items->isEmpty() || $sale->charged_at !== null) {
                    $this->cancelOpenTicket($display->id, $sale->id, $department->id);
                    continue;
                }

                $payload = [
                    'sale_id' => $sale->id,
                    'outlet_id' => $sale->outlet_id,
                    'department_id' => $department->id,
                    'department_name' => $department->name,
                    'order' => [
                        'running_number' => $sale->running_number,
                        'table_name' => $sale->table_name,
                        'name' => $sale->name,
                        'remarks' => $sale->remarks,
                        'order_option' => $sale->orderOption ? [
                            'id' => $sale->orderOption->id,
                            'name' => $sale->orderOption->name,
                        ] : null,
                        'created_at' => $sale->created_at?->toISOString(),
                        'updated_at' => $sale->updated_at?->toISOString(),
                    ],
                    'items' => $items->map(fn ($item) => [
                        'sale_item_id' => $item->id,
                        'item_id' => $item->item_id,
                        'item_name' => $itemNames->get($item->item_id, 'Unknown item'),
                        'category_id' => $item->category_id,
                        'quantity' => $item->quantity,
                        'comments' => $item->comments,
                        'modifier_json' => $item->modifier_json,
                        'variant_option_json' => $item->variant_option_json,
                        'updated_at' => $item->updated_at?->toISOString(),
                    ])->all(),
                ];
                $hash = hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));
                DB::transaction(function () use ($display, $sale, $department, $payload, $hash): void {
                    // Serialize revisions for a display. Locking the parent also covers the
                    // first revision, when there is no ticket row available to lock yet.
                    KitchenDisplay::query()->whereKey($display->id)->lockForUpdate()->firstOrFail();
                    $latest = KitchenTicket::query()
                        ->where('kitchen_display_id', $display->id)
                        ->where('sale_id', $sale->id)
                        ->where('department_id', $department->id)
                        ->latest('revision')
                        ->lockForUpdate()
                        ->first();

                    if ($latest && $latest->payload_hash === $hash) {
                        return;
                    }

                    if ($latest && ! in_array($latest->status, ['served', 'cancelled'], true)) {
                        $latest->transitionTo('cancelled');
                        DB::afterCommit(fn () => KitchenTicketChanged::dispatch($latest, 'cancelled'));
                    }

                    $ticket = KitchenTicket::create([
                        'kitchen_display_id' => $display->id,
                        'sale_id' => $sale->id,
                        'department_id' => $department->id,
                        'revision' => ($latest?->revision ?? 0) + 1,
                        'payload_hash' => $hash,
                        'payload' => $payload,
                    ]);
                    $ticket->events()->create(['event' => 'created']);
                    // The display will fetch the ticket after receiving this event, so
                    // never publish it before the revision transaction commits.
                    DB::afterCommit(fn () => KitchenTicketChanged::dispatch($ticket, 'created'));
                });
            }
        }
    }

    public function cancelForSale(Sale $sale): void
    {
        KitchenTicket::query()->where('sale_id', $sale->id)
            ->whereNotIn('status', ['served', 'cancelled'])
            ->each(function (KitchenTicket $ticket): void {
                $ticket->transitionTo('cancelled');
                KitchenTicketChanged::dispatch($ticket, 'cancelled');
            });
    }

    public function reconcileDisplay(KitchenDisplay $display): void
    {
        $activeDepartmentIds = $display->department_ids ?: [];
        KitchenTicket::query()->where('kitchen_display_id', $display->id)
            ->whereNotIn('status', ['served', 'cancelled'])
            ->when($display->is_enabled && $display->pairing_status === 'paired',
                fn ($query) => $query->whereNotIn('department_id', $activeDepartmentIds))
            ->each(function (KitchenTicket $ticket): void {
                if ($ticket->transitionTo('cancelled')) {
                    KitchenTicketChanged::dispatch($ticket, 'cancelled');
                }
            });

        if (! $display->is_enabled || $display->pairing_status !== 'paired') {
            return;
        }

        Sale::withoutGlobalScopes()->where('outlet_id', $display->outlet_id)->whereNull('charged_at')
            ->orderBy('id')->chunkById(100, function ($sales): void {
                $sales->each(fn (Sale $sale) => $this->syncSale($sale));
            });
    }

    private function cancelOpenTicket(string $displayId, string $saleId, string $departmentId): void
    {
        $ticket = KitchenTicket::query()->where('kitchen_display_id', $displayId)->where('sale_id', $saleId)
            ->where('department_id', $departmentId)->whereNotIn('status', ['served', 'cancelled'])
            ->latest('revision')->first();
        if ($ticket) {
            $ticket->transitionTo('cancelled');
            KitchenTicketChanged::dispatch($ticket, 'cancelled');
        }
    }
}
