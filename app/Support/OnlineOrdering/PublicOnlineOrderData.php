<?php

namespace App\Support\OnlineOrdering;

use App\Models\OnlineOrder;
use App\Models\OnlineOrderEvent;
use Illuminate\Support\Str;

final class PublicOnlineOrderData
{
    /**
     * @var array<string, array{label: string, message: string, terminal: bool}>
     */
    private const STATUS_DETAILS = [
        OnlineOrder::SUBMITTED => [
            'label' => 'Order received',
            'message' => 'Waiting for the store to accept your order.',
            'terminal' => false,
        ],
        OnlineOrder::ACCEPTED => [
            'label' => 'Order accepted',
            'message' => 'The store has accepted your order.',
            'terminal' => false,
        ],
        OnlineOrder::PREPARING => [
            'label' => 'Preparing your order',
            'message' => 'Your order is being prepared.',
            'terminal' => false,
        ],
        OnlineOrder::READY => [
            'label' => 'Ready for collection',
            'message' => 'Your order is ready for collection.',
            'terminal' => false,
        ],
        OnlineOrder::COMPLETED => [
            'label' => 'Order collected',
            'message' => 'This order has been collected.',
            'terminal' => true,
        ],
        OnlineOrder::CANCELLED => [
            'label' => 'Order cancelled',
            'message' => 'This order has been cancelled. Please contact the store if you need help.',
            'terminal' => true,
        ],
    ];

    public function __construct(private readonly OnlineOrder $order) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $status = $this->statusDetails($this->order->status);

        return [
            'order_number' => $this->order->order_number,
            'tracking_url' => route('online-orders.track', ['publicToken' => $this->order->public_token]),
            'status' => $this->order->status,
            'status_label' => $status['label'],
            'status_message' => $status['message'],
            'is_terminal' => $status['terminal'],
            'payment_status' => $this->order->payment_status,
            'payment_status_label' => $this->paymentStatusLabel(),
            'payment_method' => Str::headline($this->order->payment_method),
            'fulfillment_type' => Str::headline($this->order->fulfillment_type),
            'scheduled_for' => $this->order->scheduled_for?->toIso8601String(),
            'submitted_at' => $this->order->created_at?->toIso8601String(),
            'updated_at' => $this->order->updated_at?->toIso8601String(),
            'subtotal' => (float) $this->order->subtotal,
            'tax_amount' => (float) $this->order->tax_amount,
            'total_amount' => (float) $this->order->total_amount,
            'outlet' => [
                'name' => $this->order->outlet?->name,
                'address' => $this->order->outlet?->address,
                'phone' => $this->order->outlet?->phone_no,
            ],
            'items' => $this->order->items
                ->map(fn ($item) => [
                    'name' => $item->item_name,
                    'quantity' => (float) $item->quantity,
                    'line_total' => (float) $item->line_total,
                ])
                ->values()
                ->all(),
            'timeline' => $this->timeline(),
        ];
    }

    /**
     * @return list<array{status: string, label: string, occurred_at: string|null}>
     */
    private function timeline(): array
    {
        return $this->order->events
            ->filter(fn (OnlineOrderEvent $event) => filled($event->to_status) && array_key_exists($event->to_status, self::STATUS_DETAILS))
            ->sortBy([['created_at', 'asc'], ['id', 'asc']])
            ->map(function (OnlineOrderEvent $event): array {
                $status = $this->statusDetails($event->to_status);

                return [
                    'status' => $event->to_status,
                    'label' => $status['label'],
                    'occurred_at' => $event->created_at?->toIso8601String(),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array{label: string, message: string, terminal: bool}
     */
    private function statusDetails(?string $status): array
    {
        if (is_string($status) && isset(self::STATUS_DETAILS[$status])) {
            return self::STATUS_DETAILS[$status];
        }

        return [
            'label' => Str::headline((string) $status),
            'message' => 'The store is updating your order.',
            'terminal' => false,
        ];
    }

    private function paymentStatusLabel(): string
    {
        return match ($this->order->payment_status) {
            OnlineOrder::PAYMENT_PAID => 'Paid',
            OnlineOrder::PAYMENT_REJECTED => 'Payment rejected',
            default => 'Payment pending',
        };
    }
}
