<?php

namespace App\Services\OnlineOrdering;

use App\Models\Customer;
use App\Models\OnlineOrder;
use App\Models\OnlineOrderingSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OnlineOrderService
{
    public function __construct(private readonly OnlineCatalogService $catalog) {}

    public function place(OnlineOrderingSetting $setting, array $payload, string $idempotencyKey): OnlineOrder
    {
        return DB::transaction(function () use ($setting, $payload, $idempotencyKey) {
            $existing = OnlineOrder::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $existing->load('items', 'events');
            }

            $lockedSetting = OnlineOrderingSetting::query()->whereKey($setting->id)->lockForUpdate()->firstOrFail();
            $lockedSetting->load('outlet');
            $quote = $this->catalog->quote($lockedSetting, $payload['items'], $payload['fulfillment_type'] ?? 'pickup');
            $customer = $this->findOrCreateCustomer($lockedSetting, $payload);
            $number = 'WEB-'.str_pad((string) $lockedSetting->next_order_number, 6, '0', STR_PAD_LEFT);
            $lockedSetting->increment('next_order_number');

            $order = OnlineOrder::create([
                'company_id' => $lockedSetting->outlet->company_id,
                'outlet_id' => $lockedSetting->outlet_id,
                'customer_id' => $customer?->id,
                'order_number' => $number,
                'public_token' => Str::random(48),
                'idempotency_key' => $idempotencyKey,
                'status' => OnlineOrder::SUBMITTED,
                'payment_status' => 'unpaid',
                'payment_method' => 'pay_at_pickup',
                'fulfillment_type' => $payload['fulfillment_type'] ?? 'pickup',
                'customer_name' => $payload['customer']['name'],
                'customer_phone' => $payload['customer']['phone'],
                'customer_email' => $payload['customer']['email'] ?? null,
                'remarks' => $payload['remarks'] ?? null,
                'payment_receipt' => $payload['payment_receipt'] ?? null,
                'scheduled_for' => $payload['scheduled_for'] ?? null,
                'subtotal' => $quote['subtotal'],
                'tax_amount' => $quote['tax_amount'],
                'total_amount' => $quote['total_amount'],
                'fulfillment_snapshot' => ['type' => $payload['fulfillment_type'] ?? 'pickup'],
            ]);

            $order->items()->createMany($quote['items']);
            $order->events()->create(['event' => 'submitted', 'to_status' => OnlineOrder::SUBMITTED, 'metadata' => ['source' => 'web']]);

            return $order->load('items', 'events');
        });
    }

    private function findOrCreateCustomer(OnlineOrderingSetting $setting, array $payload): Customer
    {
        $customer = $payload['customer'];
        $query = Customer::withoutGlobalScopes()->where('company_id', $setting->outlet->company_id);
        if (! empty($customer['email'])) {
            $query->where('email', $customer['email']);
        } else {
            $query->where('phone_no', $customer['phone']);
        }

        return $query->firstOrCreate([], [
            'company_id' => $setting->outlet->company_id,
            'name' => $customer['name'],
            'email' => $customer['email'] ?? null,
            'phone_no' => $customer['phone'],
        ]);
    }
}
