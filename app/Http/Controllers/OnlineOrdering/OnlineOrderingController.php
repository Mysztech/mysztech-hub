<?php

namespace App\Http\Controllers\OnlineOrdering;

use App\Http\Controllers\Controller;
use App\Http\Requests\OnlineOrdering\PlaceOnlineOrderRequest;
use App\Http\Requests\OnlineOrdering\QuoteOnlineOrderRequest;
use App\Models\OnlineOrder;
use App\Services\OnlineOrdering\OnlineCatalogService;
use App\Services\OnlineOrdering\OnlineOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class OnlineOrderingController extends Controller
{
    public function __construct(
        private readonly OnlineCatalogService $catalog,
        private readonly OnlineOrderService $orders,
    ) {}

    public function outlet(string $slug): JsonResponse
    {
        $setting = $this->catalog->settingForSlug($slug);

        return response()->json(['data' => [
            'outlet' => [
                'name' => $setting->outlet->name,
                'description' => $setting->outlet->description,
                'phone' => $setting->outlet->phone_no,
                'slug' => $setting->slug,
            ],
            'ordering' => [
                'accepting_orders' => $setting->accepting_orders,
                'fulfillment_modes' => $setting->fulfillment_modes ?? ['pickup'],
                'minimum_order_amount' => (float) $setting->minimum_order_amount,
            ],
            'menu' => $this->catalog->menu($setting),
        ]]);
    }

    public function quote(QuoteOnlineOrderRequest $request, string $slug): JsonResponse
    {
        $setting = $this->catalog->settingForSlug($slug, true);

        return response()->json(['data' => $this->catalog->quote($setting, $request->validated('items'), $request->validated('fulfillment_type'))]);
    }

    public function store(PlaceOnlineOrderRequest $request, string $slug): JsonResponse
    {
        $setting = $this->catalog->settingForSlug($slug, true);
        $key = $request->header('Idempotency-Key', $request->validated('idempotency_key'));
        if (! $key) {
            throw ValidationException::withMessages(['idempotency_key' => 'An Idempotency-Key header is required.']);
        }

        $order = $this->orders->place($setting, $request->validated(), $key);

        return response()->json(['data' => $this->orderData($order)], 201);
    }

    public function show(Request $request, string $publicToken): JsonResponse
    {
        $order = OnlineOrder::query()->where('public_token', $publicToken)->with('items')->firstOrFail();

        return response()->json(['data' => $this->orderData($order)]);
    }

    private function orderData(OnlineOrder $order): array
    {
        return [
            'order_number' => $order->order_number,
            'tracking_token' => $order->public_token,
            'status' => $order->status,
            'payment_status' => $order->payment_status,
            'payment_method' => $order->payment_method,
            'fulfillment_type' => $order->fulfillment_type,
            'scheduled_for' => $order->scheduled_for?->toIso8601String(),
            'subtotal' => (float) $order->subtotal,
            'tax_amount' => (float) $order->tax_amount,
            'total_amount' => (float) $order->total_amount,
            'items' => $order->items->map(fn ($item) => [
                'name' => $item->item_name, 'quantity' => (float) $item->quantity,
                'line_total' => (float) $item->line_total, 'variant' => $item->variant_snapshot,
                'modifiers' => $item->modifier_snapshot,
            ])->values(),
        ];
    }
}
