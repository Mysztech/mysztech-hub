<?php

namespace App\Http\Controllers\OnlineOrdering;

use App\Http\Controllers\Controller;
use App\Models\OnlineOrder;
use App\Support\OnlineOrdering\PublicOnlineOrderData;
use Illuminate\Http\Response;

class OnlineOrderTrackingController extends Controller
{
    public function show(string $publicToken): Response
    {
        $order = $this->findOrder($publicToken);

        return response()
            ->view('online-orders.track', [
                'order' => (new PublicOnlineOrderData($order))->toArray(),
                'statusUrl' => url('/api/online/v1/orders/'.$publicToken),
            ])
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    private function findOrder(string $publicToken): OnlineOrder
    {
        return OnlineOrder::query()
            ->where('public_token', $publicToken)
            ->with([
                'outlet:id,name,address,phone_no',
                'items:id,online_order_id,item_name,quantity,line_total',
                'events:id,online_order_id,to_status,created_at',
            ])
            ->firstOrFail();
    }
}
