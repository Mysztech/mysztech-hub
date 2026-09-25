<?php

namespace App\Services\Webhooks;

use App\Models\Receipt;
use Illuminate\Database\Eloquent\Model;

class ReceiptCreatedWebhookPayload
{
    /**
     * Build the public webhook contract. This intentionally differs from the
     * POS sync resources: it nests receipt items and sends monetary values as
     * fixed-scale strings so an external system does not lose precision.
     *
     * @return array<string, mixed>
     */
    public function make(
        Receipt $receipt,
        string $eventId,
        string $event = 'receipt.created',
        array $affectedReceiptItemIds = [],
    ): array {
        $receipt->loadMissing([
            'customer',
            'outlet.company',
            'receiptItems',
        ]);

        return [
            'event' => $event,
            'event_version' => '2',
            'event_id' => $eventId,
            'occurred_at' => ($event === 'receipt.created' ? $receipt->created_at : $receipt->updated_at)?->copy()
                ->setTimezone(config('app.timezone'))
                ->toIso8601String(),
            'data' => [
                'receipt' => [
                    'id' => (string) $receipt->getKey(),
                    'number' => $receipt->show_uuid,
                    'status' => [
                        'code' => (string) $receipt->receipt_status,
                        'name' => $this->statusName($receipt->receipt_status),
                    ],
                    'transaction_reference' => $receipt->open_order_name,
                    'outlet' => [
                        'id' => $receipt->outlet_id,
                        'name' => $receipt->outlet?->name,
                        'company_id' => $receipt->outlet?->company_id,
                    ],
                    'shift_id' => $receipt->shift_id,
                    'running_number' => $receipt->running_number,
                    'order' => [
                        'option' => $receipt->order_option,
                        'option_id' => $receipt->order_option_id,
                        'table_name' => $receipt->table_name,
                        'started_at' => $receipt->order_start_time?->toIso8601String(),
                        'ended_at' => $receipt->order_end_time?->toIso8601String(),
                        'duration_seconds' => $receipt->duration,
                    ],
                    'cashier' => [
                        'id' => $receipt->staff_id,
                        'name' => $receipt->staff_name,
                    ],
                    'ordered_by' => [
                        'id' => $receipt->ordered_by_staff_id,
                        'name' => $receipt->ordered_by_staff_name,
                    ],
                    'customer' => $this->customer($receipt),
                    'payment' => [
                        'method' => $receipt->payment_type,
                        'amount_received' => $this->decimal($receipt, 'cash'),
                        'split_amounts' => $receipt->split_amount,
                    ],
                    'totals' => [
                        'gross_sale' => $this->decimal($receipt, 'gross_sale'),
                        'discount' => $this->decimal($receipt, 'total_discount'),
                        'tax' => $this->decimal($receipt, 'total_taxes'),
                        'included_tax' => $this->decimal($receipt, 'total_included_taxes'),
                        'cash_rounding' => $this->decimal($receipt, 'total_cash_rounding'),
                        'adjusted_price' => $this->decimal($receipt, 'adjusted_price'),
                        'net_sale' => $this->decimal($receipt, 'net_sale'),
                        'total' => $this->decimal($receipt, 'payable_amount'),
                    ],
                    'refunded_receipt_id' => $receipt->refunded_receipt_id,
                    'remarks' => $receipt->remarks,
                    'created_at' => $receipt->created_at?->copy()
                        ->setTimezone(config('app.timezone'))
                        ->toIso8601String(),
                    'items' => $receipt->receiptItems
                        ->map(fn ($item) => [
                            'id' => (string) $item->getKey(),
                            'product_id' => $item->item_id,
                            'category_id' => $item->category_id,
                            'sku' => $item->sku,
                            'barcode' => $item->barcode,
                            'name' => $item->name,
                            'quantity' => $this->decimal($item, 'quantity', 3),
                            'unit_price' => $this->decimal($item, 'price'),
                            'gross_amount' => $this->decimal($item, 'gross_amount'),
                            'discount' => $this->decimal($item, 'total_discount'),
                            'tax' => $this->decimal($item, 'total_tax'),
                            'net_sale' => $this->decimal($item, 'net_sale'),
                            'is_refunded' => (bool) $item->is_refunded,
                            'total_refunded' => $this->decimal($item, 'total_refunded'),
                            'modifiers' => $item->modifiers ?? [],
                            'variants' => $item->variants ?? [],
                            'discounts' => $item->discounts ?? [],
                            'taxes' => $item->taxes ?? [],
                            'sold_by' => $item->sold_by,
                            'unit' => $item->unit,
                            'comment' => $item->comment,
                        ])
                        ->values()
                        ->all(),
                ],
                'change' => $affectedReceiptItemIds === [] ? null : [
                    'receipt_item_ids' => array_values(array_unique($affectedReceiptItemIds)),
                ],
            ],
        ];
    }

    /**
     * @return array<string, string|null>|null
     */
    private function customer(Receipt $receipt): ?array
    {
        if ($receipt->customer) {
            return [
                'id' => (string) $receipt->customer->getKey(),
                'name' => $receipt->customer->name,
                'email' => $receipt->customer->email,
                'phone_number' => $receipt->customer->phone_no,
                'address' => $receipt->customer->address,
                'postcode' => $receipt->customer->postcode,
            ];
        }

        if (filled($receipt->customer_name)) {
            return [
                'id' => null,
                'name' => $receipt->customer_name,
                'email' => null,
                'phone_number' => null,
                'address' => null,
                'postcode' => null,
            ];
        }

        return null;
    }

    private function statusName(mixed $status): string
    {
        return match ((string) $status) {
            '1' => 'sale',
            '2' => 'refund',
            '3' => 'cancel',
            default => 'unknown',
        };
    }

    private function decimal(Model $model, string $attribute, int $scale = 2): ?string
    {
        $value = $model->getRawOriginal($attribute) ?? $model->getAttribute($attribute);

        if ($value === null || $value === '') {
            return null;
        }

        $value = (string) $value;

        if (! preg_match('/^-?\d+(?:\.\d+)?$/', $value)) {
            return $value;
        }

        [$integer, $fraction] = array_pad(explode('.', $value, 2), 2, '');

        return $integer.'.'.str_pad(substr($fraction, 0, $scale), $scale, '0');
    }
}
