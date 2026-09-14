<?php

namespace App\Http\Controllers\OnlineOrdering;

use App\Http\Controllers\Controller;
use App\Http\Requests\OnlineOrdering\PlaceOnlineOrderRequest;
use App\Http\Requests\OnlineOrdering\QuoteOnlineOrderRequest;
use App\Models\OnlineOrder;
use App\Services\OnlineOrdering\OnlineCatalogService;
use App\Services\OnlineOrdering\OnlineOrderService;
use App\Support\OnlineOrdering\PublicOnlineOrderData;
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
        $order = OnlineOrder::query()
            ->where('public_token', $publicToken)
            ->with([
                'outlet:id,name,address,phone_no',
                'items:id,online_order_id,item_name,quantity,line_total',
                'events:id,online_order_id,to_status,created_at',
            ])
            ->firstOrFail();

        return response()
            ->json(['data' => $this->orderData($order)])
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    private function orderData(OnlineOrder $order): array
    {
        return (new PublicOnlineOrderData($order))->toArray();
    }
}
