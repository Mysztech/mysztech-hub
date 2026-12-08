# MYSZTECH Universal Kiosk

## Software Requirements Specification — As-Built Demo

**Document version:** 0.4 · **Status:** Current local Flutter demo · **Date:** 3 December 2026  
**Target:** Android tablet or touchscreen kiosk  
**Companions:** [Current User Flow](mts_kiosk_user_flow%20%281%29.md) · [SDD](MYSZTECH_Kiosk_SDD.md) · [API roadmap](mts_kiosk_mvp_api_documentation%20%281%29.md)

## 1. Purpose, scope, and delivery status

MYSZTECH Universal Kiosk is a local Flutter demonstration for a shared kiosk.
It supports anonymous Food & Beverage ordering and Retail barcode checkout.
It does not currently connect to an API, database, POS, payment provider,
inventory service, kitchen display, or physical printer.

| Capability | Current status |
|---|---|
| Food & Beverage customer flow | Implemented locally |
| Retail scan-first checkout | Implemented locally |
| Services customer flow | Disabled — Coming soon |
| Device setup and shared staff PIN | Implemented locally |
| Receipt preview and demo charges | Implemented locally |
| Card/QR payment UI | Simulated only |
| API/database/POS/stock/physical printing | Not implemented |

The API roadmap is a proposed integration contract, not evidence of a working
backend. Requirements marked **Planned** are not part of the as-built demo.
Requirement and acceptance IDs below replace the v0.3 numbering; use them with
the v0.4 SDD traceability map.

## 2. Actors and operating environment

| Actor | Current responsibility |
|---|---|
| Customer | Uses Food or Retail without signing in; reviews a locally calculated order and receives a demo reference. |
| Staff/operator | Configures the device and maintains local catalogue/settings after entering the shared six-digit PIN. |
| Cashier | Receives the displayed reference only in the demo; no system lookup is connected. |
| Future POS/backend | Planned authority for catalogue, price, acceptance, payment settlement, and inventory. |

The app targets Android touchscreens in portrait or landscape. Display currency
is MYR and monetary calculations use integer sen. The receipt snapshot displays
Malaysia time (UTC+08:00).

## 3. Functional requirements

| ID | Status | Requirement |
|---|---|---|
| FR-01 | Implemented | Cold launch shall show Splash, then Device Home. Device Home shall offer Open kiosk and Configure settings. |
| FR-02 | Implemented | An unconfigured device shall disable Open kiosk and require guided setup. An activated device shall open Customer Welcome for its saved mode. |
| FR-03 | Implemented | Setup shall collect business details, an available business mode, catalogue, checkout/receipt settings, then a matching six-digit staff PIN before activation. |
| FR-04 | Implemented | Customer access shall require no account, sign-in, or industry picker. Food and Retail are the available modes. |
| FR-05 | Implemented | Food shall offer Dine-in and Takeaway. Dine-in shall require a numeric table in the configured 1–999 range when table entry is enabled; Takeaway clears the table. |
| FR-06 | Implemented | Food shall provide category navigation, search, item details, variants, add-ons, remarks, quantities, editing, removal, summary, and local charge calculation. |
| FR-07 | Implemented | Retail shall use scan-first checkout. HID scanner input ending in Enter/Tab and manual-code entry shall validate exact locally assigned barcodes. |
| FR-08 | Implemented | A simple Retail SKU shall enter/increment the basket; an item with variants shall require customer options. Retail customers can edit/remove lines and optionally add one demo paper bag. |
| FR-09 | Implemented | Food and Retail shall show review, payment selection, local confirmation, optional receipt preview, and Back to home session reset. |
| FR-10 | Implemented | Food/Retail shall offer Pay at Counter, simulated card, and simulated QR choices. No option may contact a payment processor or transfer funds. |
| FR-11 | Implemented | Counter confirmation shall be visibly pending/not paid. Card/QR confirmation shall be visibly approved **demo** only. Each confirmation shall create an `ORD-` local reference and immutable receipt snapshot. |
| FR-12 | Implemented | Receipt preview shall show local business/order data and calculated totals with Close receipt. It shall have no Print button or physical print job. |
| FR-13 | Implemented | Holding the Welcome logo shall request staff access. Tapping it and verifying the PIN shall return to Device Home. Five failed PIN attempts shall lock attempts for 30 seconds. |
| FR-14 | Implemented | Staff Settings shall protect local configuration, support Apply/Save/Discard behavior, and clear the staff session when returning to the kiosk. |
| FR-15 | Implemented | Saved configuration shall be validated before customer routes are enabled. Corrupt/incomplete saved data or unavailable staff storage shall enter recovery without resetting the PIN or exposing a fresh setup path. |
| FR-16 | Deferred | Services shall remain unavailable to customers. Retained salon code/assets are not a released appointment or booking feature. |
| FR-17 | Planned | A backend shall provide scoped device configuration, authoritative catalogue/price/availability, idempotent submission, and recovery. |
| FR-18 | Planned | POS shall own accepted-order lookup, payment settlement, official receipts, and any kitchen dispatch policy. |

## 4. Customer flows

### 4.1 Startup and entry

```mermaid
flowchart TD
  A[Splash] --> B[Device Home]
  B -->|New device: Configure settings| C[Guided setup]
  C --> D[Activate with staff PIN]
  D --> E[Saved-mode Customer Welcome]
  B -->|Activated: Open kiosk| E
  E --> F{Saved mode}
  F -->|Food| G[Food order type]
  F -->|Retail| H[Retail scan workspace]
  F -->|Services| I[Coming soon]
```

### 4.2 Food

**Start order → Dine-in/Takeaway → [valid table for Dine-in] → Menu → Item
options → Order summary → Payment → Confirmation → Receipt preview/Home.**

The customer may return from summary to continue browsing, edit/remove a line,
or change the Food order type before checkout. An empty order cannot proceed.

### 4.3 Retail

**Start checkout → Scan items / Enter code manually / Sample items → Basket →
Review & checkout → Payment → Confirmation → Receipt preview/Home.**

Retail has no customer product grid or search. Sample clothing items are an
isolated demo basket and can be directly added through the sample picker or
read from supplied scanner labels.

### 4.4 Confirmation and reset

```mermaid
flowchart LR
  A[Review] --> B[Choose local demo payment method]
  B --> C[Confirm]
  C --> D[ORD reference and receipt snapshot]
  D --> E[View local receipt preview]
  D --> F[Back to home]
  F --> G[Fresh customer session]
```

Returning home clears cart, order type, table, category/search state, reference,
and receipt snapshot. It keeps locally saved business configuration.

## 5. Staff configuration requirements

Staff can locally manage business details, Food/Retail mode, categories and
catalogue entries, variants, add-ons, local Retail barcodes, welcome/receipt
text, table settings, demo tax/service charge, printer preferences, connection
preferences, and diagnostics.

Printer transport and future backend-URL preferences are settings only. They
do not establish a printer or network session. The optional backend URL must be
HTTPS without credentials, query, or fragment.

## 6. Non-functional requirements

| ID | Requirement |
|---|---|
| NFR-01 | Customer and staff layouts shall respond to portrait, landscape, narrow displays, enlarged text, and keyboard insets. |
| NFR-02 | Primary touch controls shall remain visible/reachable where practical, with visible focus, selected, disabled, and validation states. |
| NFR-03 | Customer session state shall remain in memory and be cleared on home/reset; local configuration and PIN verifier shall remain separate. |
| NFR-04 | The raw staff PIN shall not be persisted. A salted PBKDF2 verifier and failed-attempt state shall be stored through the selected local credential adapter. |
| NFR-05 | Checkout, printing, networking, and integrations shall be described honestly as local simulation until verified on target hardware/backend. |

## 7. Acceptance scenarios

| ID | Scenario | Expected result |
|---|---|---|
| AT-01 | First launch | Device Home appears; Open kiosk is disabled; setup plus matching PIN activates the device. |
| AT-02 | Activated launch | Splash then Device Home; Open kiosk leads to saved-mode Welcome. |
| AT-03 | Food dine-in/takeaway | Invalid table stays on input; valid table carries to review/receipt; Takeaway bypasses/clears it. |
| AT-04 | Food cart | Variants, add-ons, remarks, edits, removal, quantity, and local totals are preserved. |
| AT-05 | Retail scan | Valid plain SKU adds to basket; invalid code does not; variant SKU requests options; manual entry works. |
| AT-06 | Retail sample | Sample picker may direct-add sample clothing items without changing saved catalogue. |
| AT-07 | Payment simulation | Counter remains pending; card/QR show an explicitly simulated approval; no external transaction occurs. |
| AT-08 | Receipt | Reference, frozen items, charges, total, and selected demo payment label agree across confirmation and preview. |
| AT-09 | Staff access | Incorrect/cancelled PIN does not open settings; five failures lock for 30 seconds; return clears staff session. |
| AT-10 | Services | A new setup cannot select Services and a saved Services setup shows Coming soon. |

## 8. Planned integration decisions

Before production, confirm the real API/OpenAPI source, device enrolment,
outlet scope, catalogue ownership, tax/rounding, stock/availability, order
submission/idempotency, cashier settlement, official receipts, physical
printing, and Food kitchen dispatch. These are not verified by this demo.
