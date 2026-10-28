<?php

namespace App\Http\Controllers\api\v2;

use App\Events\KitchenTicketChanged;
use App\Http\Controllers\Controller;
use App\Models\KitchenDisplay;
use App\Models\KitchenTicket;
use App\Models\KitchenTicketEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class KitchenTicketController extends Controller
{
    public function index(Request $request)
    {
        /** @var KitchenDisplay $display */
        $display = $request->attributes->get('kitchenDisplay');
        $limit = min((int) $request->query('limit', 50), 100);
        abort_unless($limit >= 1, 422, 'The limit must be between 1 and 100.');
        $cursor = $request->query('cursor');
        abort_unless($cursor === null || ctype_digit((string) $cursor), 422, 'The cursor must be a non-negative event ID.');

        if ($cursor !== null) {
            $events = KitchenTicketEvent::query()
                ->whereHas('ticket', fn ($query) => $query->where('kitchen_display_id', $display->id))
                ->with('ticket')
                ->where('id', '>', (int) $cursor)
                ->orderBy('id')
                ->limit($limit)
                ->get();
            $nextCursor = (int) ($events->last()?->id ?? $cursor);
            $data = [
                'tickets' => $events->pluck('ticket')->unique('id')->values(),
                'events' => $events->map(fn (KitchenTicketEvent $event) => [
                    'id' => $event->id, 'event' => $event->event, 'ticket_id' => $event->kitchen_ticket_id,
                ])->values(),
                'next_cursor' => (string) $nextCursor,
                'has_more' => KitchenTicketEvent::query()
                    ->whereHas('ticket', fn ($query) => $query->where('kitchen_display_id', $display->id))
                    ->where('id', '>', $nextCursor)->exists(),
            ];
        } else {
            // Capture the baseline first. A concurrent change is either reflected in the
            // snapshot or returned again after this cursor; it can never be skipped.
            $baseline = (int) KitchenTicketEvent::query()
                ->whereHas('ticket', fn ($query) => $query->where('kitchen_display_id', $display->id))
                ->max('id');
            $data = [
                'tickets' => KitchenTicket::query()->where('kitchen_display_id', $display->id)
                    ->whereNotIn('status', ['served', 'cancelled'])->orderBy('created_at')->get(),
                'events' => [],
                'next_cursor' => (string) $baseline,
                'has_more' => KitchenTicketEvent::query()
                    ->whereHas('ticket', fn ($query) => $query->where('kitchen_display_id', $display->id))
                    ->where('id', '>', $baseline)->exists(),
            ];
        }
        $display->update(['last_seen_at' => now()]);
        return $this->return_api(true, Response::HTTP_OK, null, $data, null);
    }

    public function updateStatus(Request $request, KitchenTicket $kitchenTicket)
    {
        $data = $request->validate(['status' => ['required', Rule::in(KitchenTicket::STATUSES)]]);
        $display = $request->attributes->get('kitchenDisplay');
        $kitchenTicket = DB::transaction(function () use ($kitchenTicket, $display, $data, $request): KitchenTicket {
            $ticket = KitchenTicket::query()->whereKey($kitchenTicket->id)->lockForUpdate()->firstOrFail();
            abort_unless($ticket->kitchen_display_id === $display->id, 404);
            $changed = $ticket->transitionTo($data['status'], $request->user()->id);
            if ($changed) {
                $change = $data['status'] === 'cancelled' ? 'cancelled' : 'updated';
                DB::afterCommit(fn () => KitchenTicketChanged::dispatch($ticket, $change));
            }
            return $ticket;
        });
        $display->update(['last_seen_at' => now()]);
        return $this->return_api(true, Response::HTTP_OK, null, $kitchenTicket->fresh(), null);
    }

    public function acknowledge(Request $request, KitchenTicket $kitchenTicket)
    {
        $display = $request->attributes->get('kitchenDisplay');
        $kitchenTicket = DB::transaction(function () use ($kitchenTicket, $display, $request): KitchenTicket {
            $ticket = KitchenTicket::query()->whereKey($kitchenTicket->id)->lockForUpdate()->firstOrFail();
            abort_unless($ticket->kitchen_display_id === $display->id, 404);
            if ($ticket->delivered_at === null) {
                $ticket->update(['delivered_at' => now()]);
                $ticket->events()->create(['event' => 'delivery_acknowledged', 'actor_user_id' => $request->user()->id]);
                DB::afterCommit(fn () => KitchenTicketChanged::dispatch($ticket, 'updated'));
            }
            return $ticket;
        });
        $display->update(['last_seen_at' => now()]);
        return $this->return_api(true, Response::HTTP_OK, null, $kitchenTicket->fresh(), null);
    }
}
