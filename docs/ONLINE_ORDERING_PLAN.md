# Online Ordering Plan

## Objective and scope

Add a branded, mobile-first web ordering channel that uses the POS catalog, inventory, tax, discounts, printers, receipts, and reporting without exposing the staff/mobile-sync API. The recommended first release supports guest checkout, pickup and delivery-ready fulfillment, online payment plus pay-at-pickup where enabled, order tracking, and an outlet order queue.

This is intentionally direct ordering (the merchant's own storefront), not a marketplace connector for GrabFood/Foodpanda. Marketplace integration can be added later through the same order-import boundary.

## Product standard

Customers can choose an outlet, browse a real-time menu, search/filter items, select variants and required modifiers, see availability and a server-calculated total, choose ASAP or a scheduled pickup slot, check out as a guest, pay safely, and track the order. Staff can accept/reject, set prep time, progress the order, print it to the appropriate kitchen destination, and complete/refund it with a complete audit trail.

## Architecture decision

Keep online orders separate from `Sale` and `Receipt` until a payment/acceptance decision is final. Use `OnlineOrder` as the canonical customer-facing aggregate, with immutable item/price/tax snapshots. Its confirmed order is converted by one transactional service into the existing `Sale` and `SaleItem` records; final payment then produces the existing `Receipt` and `ReceiptItem` records through an explicit adapter. Store the linking IDs on the online order. Do not call the generic `sync/pending-changes` endpoint from the storefront.

This retains POS accounting and reporting while avoiding staff API exposure, duplicate inventory deductions, and ambiguous cancellation/refund behaviour.

## Lifecycle and rules

`draft -> pending_payment -> paid -> submitted -> accepted -> preparing -> ready -> completed`

`submitted` may become `rejected` or `cancelled`; paid orders may become `refund_pending -> refunded`. Delivery adds `out_for_delivery` between `ready` and `completed`. State transitions are enforced by a service/policy, logged in `online_order_events`, and published to the outlet and tracking channel. Paid is only set by a verified payment-provider webhook, never from a browser return URL.

At order submission, calculate every price, discount, tax, fee, and total server-side; hold/revalidate stock in a database transaction using the outlet's `inventory_outlet` row locks; then create the POS sale once. Release reservations when payment expires, the outlet rejects/cancels, or a refund restocks under the approved policy. Do not deduct twice when the receipt is later created.

## Implementation phases

### 1. Online-order domain and outlet configuration

- Add migrations/models/enums for `online_orders`, `online_order_items`, `online_order_payments`, `online_order_events`, `online_order_reservations`, and outlet online-ordering settings (enablement, slug, preparation time, hours, pickup schedule, fulfillment modes, minimum order, delivery fee/zones, allowed payment methods).
- Snapshot customer contact and address data on the order. Link `customer_id` where the guest matches an existing company customer, but do not require an account in v1.
- Add a per-outlet customer-safe public ID/order number, idempotency key, payment expiry, fulfillment timestamps, sale/receipt IDs, and source (`web` initially).
- Extend `Outlet` with online-ordering relations/settings; add an online-order feature flag at company/outlet level using the existing feature pattern.

### 2. Catalog, quote, and checkout services

- Add `OnlineCatalogService` to project only outlet-enabled items, representations/images, categories, variants, modifiers, taxes, and eligible discounts. Hide unassigned, disabled, unavailable, or out-of-stock items; never leak cost, stock quantity, staff fields, or internal IDs beyond needed opaque IDs.
- Add `OnlineOrderPricingService` and `OnlineOrderSubmissionService`; use them from every endpoint and admin action. They validate modifier requirements, variants, time slots, delivery eligibility, order minimums, pricing, taxes, and inventory in one place.
- Add stock reservation and release services based on the current outlet inventory transaction rules. Lock inventory rows in a deterministic order and use idempotency keys for submission and payment callbacks.
- Add `PosOrderAdapter` to create/update one `Sale` and its `SaleItem` snapshot data, request kitchen printing through the existing flow, and create/link one `Receipt` only at the defined finalization point.

### 3. Public API and storefront

- Create a separate route file (for example `routes/online-ordering.php`) loaded from `routes/api.php`, under `/api/online/v1`. Keep it outside the staff Sanctum route group; apply tight rate limits, input validation, CORS policy, and abuse protection.
- Endpoints: public outlet lookup/menu; item search; quote; checkout/order create; payment-session creation; payment webhook; status lookup through an opaque signed tracking token; optional order-history endpoints once account/OTP auth is added.
- Build a dedicated mobile-first storefront under a stable URL such as `/order/{outlet-slug}`. Screens: outlet/service selection, catalog/item customization, cart, fulfillment/contact, payment, confirmation, and live tracking. Make it accessible (keyboard, contrast, error summary), fast, and recoverable after a failed payment.
- Use existing item-image serving only after verifying public-safe authorization and paths; otherwise introduce a dedicated public media route/CDN policy.

### 4. Payments, notifications, and operations

- Define a `PaymentGateway` interface with a first provider adapter selected for the target market; persist provider transaction IDs, payload hashes, statuses, failures, refunds, and webhook event IDs. Verify webhook signatures and make every handler replay-safe.
- Add queued confirmation/status messages (email first; SMS/WhatsApp/push later through adapters), using the existing queue approach. Reuse digital receipts after a receipt exists.
- Add dedicated realtime outlet order events/channels. The POS/order screen receives new-order and state-change alerts; customer tracking receives sanitized status/ETA updates only.
- Add Filament resources/pages for channel settings, publishing menu items, operating hours, payment methods, delivery/pickup rules, order queue, timeline, refund/cancel reason, and basic online-sales/fulfillment reporting. Add roles/permissions for acceptance, status updates, and refunds.

### 5. Rollout and next capabilities

- Pilot at one outlet with pickup, one gateway, guest checkout, fixed prep time, and manual acceptance. Train staff and monitor abandoned checkout, payment failures, acceptance time, cancellation, and stock mismatches.
- Then enable delivery zones/fees and scheduled orders; add customer OTP/accounts, saved addresses, promotions/loyalty, and marketplace imports only after the direct channel is stable.

## Critical files and additions

- Modify route bootstrap: `routes/api.php`; add `routes/online-ordering.php`.
- Reuse/extend: `app/Models/Outlet.php`, `Item.php`, `Inventory.php`, `Sale.php`, `SaleItem.php`, `Receipt.php`, `ReceiptItem.php`, `Customer.php`, `OrderOption.php`, `app/Observers/InventoryTransactionObserver.php`, existing receipt jobs/webhooks, and Filament Customer resources.
- Add models/enums/migrations/controllers/requests/resources/services/jobs/events/policies under `app/OnlineOrdering/` (or the repository's equivalent namespaced folders) rather than expanding the generic POS sync controllers.
- Add a customer-facing Blade/Livewire or JS storefront under `resources/views/online-ordering` and `resources/js/online-ordering`; choose the existing frontend conventions during implementation.
- Add feature tests under `tests/Feature/OnlineOrdering` and unit tests for pricing, state transitions, stock reservation, and payment webhook verification.

## Verification

- Run migrations and the full existing Pest/Laravel suite; add API contract and browser-flow tests for the public storefront.
- Test public tenant isolation, disabled outlet/items, stock race/oversell, stale price/cart, invalid modifiers, duplicate checkout and webhook delivery, payment failure/expiry, acceptance/rejection, kitchen dispatch, cancellation/refund, receipt creation, and inventory reconciliation.
- Pilot using gateway sandbox/webhook signature verification, a real POS device/printer or test endpoint, and a second concurrent checkout against the final unit of stock.
