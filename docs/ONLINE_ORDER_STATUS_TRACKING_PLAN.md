# Online Order Status Tracking Plan

## Recommended first release

Add a public, mobile-first tracking page at `/track-order/{publicToken}`. After a successful checkout, redirect the customer to this page. It shows the current order state immediately and refreshes its status every 15 seconds.

Use the existing 48-character `online_orders.public_token` as the guest access credential. Do not use the order number for lookups and do not require an account or login.

This is deliberately polling-based for the first release. It is reliable, simple to operate, and is sufficient for the staff-driven status updates already available in the POS. Realtime broadcasting can be added later without changing the public tracking URL or data contract.

## Customer experience

The tracking page should show:

- Outlet name and contact details.
- Order number and a prominent current-status card.
- Customer-friendly next-step copy:
  - `submitted`: `Waiting for the store to accept your order.`
  - `accepted`: `The store has accepted your order.`
  - `preparing`: `Your order is being prepared.`
  - `ready`: `Your order is ready for collection.`
  - `completed`: `Order collected.`
  - `cancelled`: `This order has been cancelled. Please contact the store if you need help.`
- A timeline of actual completed milestones and timestamps. Do not display a made-up timestamp for `preparing`, because the current schema has no `preparing_at` field and the workflow may move directly from `accepted` to `ready`.
- Item summary, total, payment status, fulfillment method, and collection details.
- A **Refresh** button, a **Copy tracking link** button, and a reminder to save the link.
- `Last updated` information and an accessible `aria-live="polite"` status update.

Polling should pause while the tab is hidden, refresh when it returns to the foreground, avoid overlapping requests, back off after an error or `429`, and stop after `completed` or `cancelled`.

## Implementation steps

1. Create `app/Support/OnlineOrdering/PublicOnlineOrderData.php`.
   - Define one explicit allowlist for the public order representation.
   - Map the current status to customer copy, terminal status, completed milestones, safe item display data, and outlet public contact data.
   - Expose only `{ status, occurred_at }` for timeline events; do not expose actor IDs, event metadata, cancellation notes, internal IDs, customer details, remarks, payment-receipt paths, stock data, or complete variant/modifier snapshots.

2. Add `app/Http/Controllers/OnlineOrdering/OnlineOrderTrackingController.php` and a named web route in `routes/web.php`.
   - Route: `GET /track-order/{publicToken}`, named `online-orders.track`.
   - Constrain the token to `[A-Za-z0-9]{48}` and resolve it by `public_token` with the outlet, items, and chronological events eager-loaded.
   - Render the initial server-side tracking page so it works without JavaScript.
   - Do not reject an existing order merely because the outlet is now closed or new orders are disabled.
   - Set `Cache-Control: private, no-store`, `Referrer-Policy: no-referrer`, and `X-Robots-Tag: noindex, nofollow`.

3. Update `app/Http/Controllers/OnlineOrdering/OnlineOrderingController.php`.
   - Replace the private `orderData()` array with `PublicOnlineOrderData` for both create and status responses.
   - Include `tracking_url`, public outlet details, current status/payment fields, safe item summary, lifecycle times, and sanitized timeline entries.
   - Do not return the tracking token again in the normal status payload.

4. Add `resources/views/online-orders/track.blade.php` and `resources/js/online-order-tracking.js`.
   - Build a responsive order-summary and status-timeline UI using the storefront visual language.
   - Refresh through the existing status endpoint using text-safe DOM updates only.
   - Register the script as a Vite entry in `vite.config.js`.

5. Update `app/Filament/Storefront/Pages/StorefrontPage.php`.
   - After `OnlineOrderService::place()` succeeds, redirect to `route('online-orders.track', $order->public_token)` instead of only showing the current success notification.
   - Change the wording to match the initial real state: the new order is `submitted`, not yet accepted or ready for collection.
   - Preserve the cart/form and display validation errors when checkout fails; redirect only after the transaction succeeds.

6. Separate status polling from the shared online-ordering rate limit.
   - Add a dedicated tracking limiter in `app/Providers/AppServiceProvider.php` and apply it only to `GET /api/online/v1/orders/{publicToken}` in `routes/online-ordering.php`.
   - Key limits by token and IP, retaining an aggregate IP limit. This prevents several tracker tabs behind one connection from interfering with catalog, quote, or checkout traffic.

## Why a separate `/track-order` URL

The storefront panel already owns `/order/{slug}`. Putting tracking under a separate `/track-order/{publicToken}` namespace prevents an ambiguous conflict with an outlet slug such as `track` and keeps customer status links stable outside the catalogue route.

## Lifecycle source of truth

Keep staff transitions in `app/Services/OnlineOrdering/OnlineOrderWorkflow.php`. It already row-locks the order, validates the supported transitions, updates the relevant timestamps, and records an `online_order_events` entry. The tracker is read-only and must never transition an order.

The initial release supports the current implemented states only:

`submitted → accepted → preparing → ready → completed`

with cancellation from `submitted`, `accepted`, or `preparing`; `accepted → ready` is also valid. The broader payment/refund lifecycle described in `docs/ONLINE_ORDERING_PLAN.md` is not implemented yet and should not be presented to customers until its backend states exist.

## Security and privacy

- Treat the tokenized URL as a bearer link: anyone with it can view the order.
- Keep the existing high-entropy token; never fall back to sequential IDs or order numbers.
- Return uniform `404` responses for malformed and unknown tokens.
- Avoid recording full tokenized URLs in analytics and request logs where possible; do not load third-party analytics on tracking pages.
- Escape outlet/item data in the tracking page and never expose customer PII, staff identities, arbitrary event metadata, or uploaded payment receipts.
- HTTPS is required in production.

## Verification

Add `tests/Feature/OnlineOrderTrackingTest.php` covering:

- Valid anonymous tracking-page and API access.
- `404` for malformed or unknown tokens.
- The public response contains only allowlisted data and omits PII, remarks, receipt paths, event metadata, and internal IDs.
- Correct timeline/progress for `submitted → accepted → preparing → ready → completed`, direct `accepted → ready`, and cancellation.
- Public-page status/security headers and escaped item/outlet names.
- Checkout redirects to the tracking URL only after a successful order creation.
- Tracking continues to work when the outlet stops accepting new orders.
- Rate-limit behaviour and no effect on checkout/quote endpoints.

Then run the full test suite, verify at a 375px mobile viewport, and manually change an order through **Accept**, **Preparing**, **Ready**, and **Collected** in the staff Online Orders resource to confirm the page refreshes correctly.
