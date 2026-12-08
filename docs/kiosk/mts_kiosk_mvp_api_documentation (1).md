# MYSZTECH Universal Kiosk — Future API Integration Proposal

**Document version:** 0.4 · **Status:** Proposed; not implemented · **Date:** 3 December 2026  
**Companions:** [SRS](MYSZTECH_Kiosk_SRS.md) · [SDD](MYSZTECH_Kiosk_SDD.md) · [Current User Flow](mts_kiosk_user_flow%20%281%29.md)  
**API source:** [API Kiosk.json](API%20Kiosk.json), MTS POS SYSTEM, OpenAPI 3.1.0, API version 0.0.1.

## 1. Current implementation

The app makes no API calls and has no connected database or POS. Settings and
catalogues are local; carts, references, and receipt snapshots exist in memory.
Saving the future backend URL does not enable synchronization.

Food and Retail are enabled. Retail is scan-first. Services is Coming soon.
Food/Retail offer Pay at Counter plus simulated card and QR choices. Electronic
approval is a demo label; it never establishes real payment.

This document proposes future integration. No database technology/schema has
been selected in the Flutter project. Backend route definitions, persistence,
credentials, settlement, and production rollout require team agreement.

## 2. Current screen-to-integration mapping

| Current action | Implemented behavior | Future work |
|---|---|---|
| Splash/Device Home | Read local configuration | Enrolment, device/outlet scope, configuration freshness |
| Configure settings | Shared PIN, local settings/catalogue edits | Operator permissions and source of truth |
| Food menu/options | Bundled or saved catalogue and choices | Outlet catalogue, stable option IDs, current price/availability |
| Food order type/table | Local optional numeric range | Server validation at quote and submit |
| Retail scan/manual entry | Exact local barcode match | Barcode-to-SKU mapping and inventory authority |
| Sample items | Isolated practice basket | Prevent practice fixtures entering live checkout |
| Review | Integer-sen subtotal and demo rates | Authoritative quote, taxes/fees, stock validation |
| Counter confirm | Local ORD reference | Idempotent accepted order and recoverable server reference |
| Card/QR simulation | Local demo approval | Approved terminal/provider lifecycle and verification |
| View receipt | Local snapshot and Close receipt | Accepted server snapshot and verified payment status |
| Printer settings | Saved preferences only | Physical transport adapter and error handling |
| Services | Disabled | Product-scope decision before service API work |

## 3. Routes in the supplied OpenAPI

The JSON declares `https://mts-pos-staging.laravel.cloud/api` as its server.
The paths below were checked against that local file only. Runtime access,
authorization, payload compatibility, and staging behavior have not been tested.
Append the relative `/v2/...` paths to the base once.

| Area | Operations listed in supplied JSON | Mapping still to confirm |
|---|---|---|
| Staff/device/outlet | `POST /v2/validate-license-key`, `POST /v2/login`, `POST /v2/login-pin`, `POST /v2/staff-session/logout`, `GET /v2/outlets/list`, `GET /v2/pos-devices/list` | Device enrolment, roles, scope, credential lifecycle |
| Catalogue | `GET /v2/items/list`, `GET /v2/items/{id}`, `GET /v2/categories/list`, `GET /v2/item-outlet/list`, `GET /v2/item-outlet-prices/list`, `GET /v2/item-representations/list`, `GET /v2/pages/list`, `GET /v2/page-items/list` | Outlet membership, price precedence, barcode fields, images, pagination |
| Options/inventory | `GET /v2/item-modifiers/list`, `GET /v2/modifiers/list`, `GET /v2/modifier-options/list`, `GET /v2/variant-options/list`, `GET /v2/inventories/list`, `GET /v2/inventory-outlet/list` | Required options, stable identities, surcharge and stock semantics |
| Food/tax | `GET /v2/order-options/list`, `GET /v2/taxes/list`, `GET /v2/item-taxes/list`, `GET /v2/order-option-tax/list`, `GET /v2/outlet-tax/list`, `GET /v2/category-tax/list` | Allowed order types, table field, authoritative tax and rounding |
| Payment/records | `GET /v2/payment-types/list`, `GET /v2/outlet-payment-types/list`, `GET /v2/sales/{id}`, `GET /v2/sale-items/list`, `GET /v2/receipts/{id}`, `GET /v2/receipt-items/list` | Cashier lookup, verified settlement, official receipt |
| Adjacent operations | `POST /v2/send-receipt`, `POST /v2/sync/check`, `POST /v2/sync/pending-changes`, `POST /v2/kitchen-displays/pair/start`, `POST /v2/kitchen-displays/{kitchenDisplay}/pair/confirm` | Agree applicability; pairing is distinct from order dispatch |

Route presence does not establish a suitable kiosk write contract. The backend
must explain whether existing write/sync operations support kiosk acceptance or
a dedicated adapter is needed.

## 4. Proposed Food/Retail contract

Every endpoint in this section is **a proposal**, absent from the supplied
OpenAPI and not implemented in Flutter. Example identifiers/payloads are
synthetic. Use JSON headers and scoped device authorization; the server derives
authorized outlet scope.

| Proposed operation | Result | Purpose |
|---|---:|---|
| `POST /v2/kiosk/device/enroll` | 201 | Protected enrolment with short-lived code |
| `POST /v2/kiosk/device/refresh` | 200 | Device credential rotation |
| `GET /v2/kiosk/device/config` | 200 | Mode, business/table/receipt settings, catalogue version |
| `GET /v2/kiosk/catalog?mode={mode}` | 200 | Scoped catalogue, barcodes, options, prices, availability |
| `POST /v2/kiosk/quotes` | 200 | Validate choices and return expiring authoritative totals |
| `POST /v2/kiosk/orders` | 201 | Accept an order against a quote |
| `GET /v2/kiosk/submissions/by-client/{client_request_id}` | 200 | Recover an uncertain attempt |
| `GET /v2/kiosk/orders/{order_id}` | 200 | Accepted snapshot, payment state, receipt data |

### 4.1 Catalogue/configuration rules

Agree which business/catalogue fields staff can change locally and which are
server-owned. Keep device/printer preferences local unless central management
is explicitly selected. Map legacy envelopes, pagination, nullability, and
string/number money into typed models and integer sen.

Catalogue items need stable item, SKU, category, variant, and add-on IDs.
Retail barcodes must map to exact sellable SKU identities; preserve leading
zeros and agreed case handling. Current Flutter options contain names and
surcharges rather than backend IDs, so an identity mapping/model extension is
required. Do not submit a display name as if it were a stable option ID.

### 4.2 Illustrative quote

```json
{
  "mode": "food",
  "order_type": "dine_in",
  "table_number": 10,
  "lines": [
    {
      "item_id": "item_demo_burger",
      "quantity": 1,
      "variant_option_ids": [],
      "add_on_option_ids": ["addon_demo_cheese"],
      "remarks": "No onions"
    }
  ]
}
```

Takeaway uses the agreed value (proposed `take_away`) and omits table number.
Retail uses `mode: "retail"`, stable SKU lines, and no Food order/table fields.
A live paper-bag line needs a backend-owned sellable item.

```json
{
  "quote_id": "q_demo_01",
  "currency": "MYR",
  "expires_at": "2026-12-03T11:05:00+08:00",
  "lines": [
    {
      "item_id": "item_demo_burger",
      "quantity": 1,
      "base_unit_price_sen": 1590,
      "variant_unit_surcharge_sen": 0,
      "add_ons": [
        { "id": "addon_demo_cheese", "unit_surcharge_sen": 200 }
      ],
      "line_total_sen": 1790
    }
  ],
  "base_subtotal_sen": 1590,
  "variant_total_sen": 0,
  "add_on_total_sen": 200,
  "subtotal_sen": 1790,
  "tax_sen": 0,
  "service_charge_sen": 0,
  "total_sen": 1790
}
```

This zero-charge example is RM15.90 + RM2.00 = RM17.90. Live rates, rounding,
fees, and availability must come from the server contract.

### 4.3 Illustrative counter submission

Generate the client request ID once per confirmed attempt, persist minimal
recovery metadata before sending, and reuse it as `Idempotency-Key`.

```json
{
  "client_request_id": "bb8eb5d4-18ec-4b05-8331-ecbedcb83a44",
  "quote_id": "q_demo_01",
  "payment_method": "pay_at_counter"
}
```

Illustrative accepted response:

```json
{
  "record_type": "order",
  "id": "ord_demo_01",
  "reference": "ORD-0001",
  "status": "accepted",
  "payment_status": "pending",
  "payment_method": "pay_at_counter",
  "currency": "MYR",
  "total_sen": 1790
}
```

Return or make retrievable an immutable accepted item/price snapshot for receipt
rendering. Use a backend reference because the local counter resets on restart.
Acceptance and settlement remain separate states.

Real electronic payments need provider/terminal initiation, correlation,
verification, expiry/cancellation, failure, and recovery contracts. The current
demo approval buttons cannot establish live payment status. Decide whether the
first live rollout is counter only or includes verified electronic payment.

## 5. State, pricing, and recovery proposal

1. Obtain a server quote before live submit; refresh on expiry or draft changes.
2. Present changed price/availability for customer review.
3. Block concurrent confirms and deduplicate by scoped attempt identity.
4. On timeout, reconcile the original attempt; do not create another key while
   the prior outcome remains uncertain.
5. Persist unresolved production attempt metadata across restart separately
   from customer-session reset.
6. Let only verified POS/provider settlement change an order to paid.
7. Preserve an accepted reference through receipt/printing/dispatch failures.

| Condition | Proposed response | UI handling |
|---|---|---|
| Invalid table/options/quantity | 422 invalid_selection | Preserve draft and show field error |
| Price/item changed | 409 quote_changed or item_unavailable | Refresh and review |
| Expired quote | 409 quote_expired | Requote |
| Same key/different payload | 409 idempotency_conflict | Reconcile original attempt |
| Invalid/forbidden credentials | 401/403 | Approved refresh or operator assistance |
| Submit timeout/5xx | Unknown outcome | Same-attempt lookup; block conflicting submit |

These outcomes/codes are not implemented by the current local checkout.

## 6. Services decision gate

Services is outside current customer scope. The retained code supports one
salon selection per category without date/time. The earlier single-appointment
slot and BKG-reference design is superseded as a current-app description.

Decide whether future Services should use service orders matching the retained
flow or a new scheduling product. Appointments require new requirements for
time zones, duration, capacity, atomic reservation, cancellation, and concurrency.
No appointment endpoint is approved or implemented here.

## 7. Integration plan and acceptance

1. Confirm scope, authorization, source of truth, server payloads, barcode/option
   identities, taxes, and backend/database responsibilities.
2. Add config/catalogue adapters to the active universal flow.
3. Add quotes, idempotent submit, restart recovery, and scoped record lookup.
4. Integrate cashier settlement or approved real electronic payment.
5. Validate hardware printing and the agreed Food kitchen-dispatch policy.
6. Pilot on the target device with practice fixtures isolated from live orders.

Acceptance must cover invalid selections, price/stock changes, duplicate taps,
lost responses, restart recovery, outlet-scope restrictions, verified payment,
cashier lookup, and printer failure. Local widget tests do not establish a
staging or hardware pass.

