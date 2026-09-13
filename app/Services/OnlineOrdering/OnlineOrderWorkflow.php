<?php

namespace App\Services\OnlineOrdering;

use App\Models\OnlineOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OnlineOrderWorkflow
{
    public function transition(OnlineOrder $order, string $toStatus, ?string $reason = null): OnlineOrder
    {
        return DB::transaction(function () use ($order, $toStatus, $reason) {
            $locked = OnlineOrder::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (! $locked->canTransitionTo($toStatus)) {
                throw ValidationException::withMessages(['status' => "{$locked->status} orders cannot move to {$toStatus}."]);
            }

            $fromStatus = $locked->status;
            $timestamps = match ($toStatus) {
                OnlineOrder::ACCEPTED => ['accepted_at' => now()],
                OnlineOrder::READY => ['ready_at' => now()],
                OnlineOrder::COMPLETED => ['completed_at' => now()],
                OnlineOrder::CANCELLED => ['cancelled_at' => now()],
                default => [],
            };
            $locked->update(['status' => $toStatus, ...$timestamps]);
            $locked->events()->create([
                'event' => 'status_changed',
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'actor_type' => auth()->check() ? 'staff' : 'system',
                'actor_id' => auth()->id(),
                'metadata' => $reason ? ['reason' => $reason] : null,
            ]);

            return $locked->fresh(['items', 'events']);
        });
    }
}
