# MYSZTECH Universal Kiosk — Current User Flow

**Document version:** 0.4 · **Status:** As-built Flutter demo · **Date:** 3 December 2026  
**Platform:** Flutter/Dart on Android kiosk or tablet  
**Companions:** [SRS](MYSZTECH_Kiosk_SRS.md) · [SDD](MYSZTECH_Kiosk_SDD.md) · [API roadmap](mts_kiosk_mvp_api_documentation%20%281%29.md)

## 1. Scope and status

This document describes the app in this repository, not the earlier browser
prototype. It is an offline/local demo: it has no live API, database, POS,
stock control, payment gateway, kitchen dispatch, or physical printing.

Food & Beverage and Retail are customer-facing modes. Services is retained as
future implementation and visual reference material, but is **Coming soon**
in the shipped app and cannot be selected for a new device or ordered by a
customer.

```mermaid
flowchart LR
  A[Splash] --> B[Device Home]
  B -->|Open kiosk| C[Saved-mode Welcome]
  B -->|Configure settings| D[Setup or staff PIN]
  C -->|Food| E[Food order]
  C -->|Retail| F[Retail scan checkout]
```

## 2. Device entry and setup

1. Every cold launch shows a splash while local configuration is read.
2. The app then opens **Device Home**, with **Open kiosk** and **Configure settings**.
3. On a new device, Open kiosk is disabled. Configure settings starts the guided setup:
   **Business information → Business mode → Catalog → Checkout & receipt →
   Review & activate**.
4. Activation requires a matching six-digit shared staff PIN. It saves the
   configuration locally and opens the saved-mode Customer Welcome.
5. On an activated device, Open kiosk opens Customer Welcome for the saved
   mode. Configure settings requires the existing staff PIN.
6. Corrupt, incomplete, or unreadable saved data opens protected recovery; it
   never silently starts a fresh configuration or resets a PIN.

Customer access has no sign-in, account, or industry chooser.

## 3. Customer Welcome and staff access

Customer Welcome shows the saved mode and a single primary action:

| Saved mode | Action | Result |
|---|---|---|
| Food & Beverage | **Start order** | Choose Dine-in or Takeaway |
| Retail | **Start checkout** | Open scan-first self-checkout |
| Services (old saved setup only) | **Coming soon** | No customer ordering |

- Hold the MYSZTECH logo on Customer Welcome to open the staff-PIN prompt.
- Tap the logo and verify the PIN to return to Device Home. This clears the
  customer session but does not open Staff Settings.
- Five incorrect PIN attempts cause a 30-second cooldown that survives restart.

## 4. Food & Beverage order

```mermaid
flowchart TD
  W[Food Welcome] --> T{Dine-in or Takeaway}
  T -->|Dine-in and table prompt enabled| N[Enter table number]
  T -->|Takeaway or prompt disabled| M[Menu]
  N -->|Valid table| M
  M --> I[Item details and options]
  I -->|Add to order| M
  M --> R[Order summary]
  R --> P[Payment]
  P --> C[Confirmation and optional receipt preview]
  C -->|Back to home| W
```

- Dine-in asks for an integer table number in the configured range (default
  1–20; staff may configure 1–999). Takeaway clears any table number.
- The menu has category navigation, search, a product grid, and order context.
- An item can have a variant, optional add-ons, a customer remark, and quantity.
- Customers can edit or remove lines from Order summary and continue browsing.
- Demo tax and service charge are calculated independently from the full item
  subtotal, rounded once to the nearest sen.

## 5. Retail scan-first checkout

```mermaid
flowchart TD
  W[Retail Welcome] --> S[Scan your items]
  S -->|Valid simple SKU| B[Basket]
  S -->|SKU needs size or colour| O[Choose item options]
  O --> B
  B --> R[Review and checkout]
  R --> P[Payment]
  P --> C[Confirmation and optional receipt preview]
```

- Retail does **not** show a customer product catalogue, category rail, or
  search field. Staff manage the retail catalogue in Settings.
- A USB/Bluetooth HID scanner sends a barcode followed by Enter or Tab. The
  scoped scanner listener is active only on the scan workspace.
- **Enter code manually** is a modal fallback. Unknown, malformed, and
  overlong codes do not change the basket.
- A barcode for a product with no variants adds/increments a basket line.
  A product-level barcode with variants opens options instead of guessing a
  size or colour.
- Customers can change quantity, edit an item, remove an item, and optionally
  add one RM0.50 demo paper bag. A bag cannot form an order by itself.
- **Sample items** opens an isolated clothing-demo picker. These sample items
  can be added directly to the basket or scanned from the supplied labels;
  they do not modify the saved store catalogue.

## 6. Payment, confirmation, and receipt

All payment actions are local simulations. No funds are moved and no order is
sent outside the device.

| Mode | Available demo methods | Confirmation status |
|---|---|---|
| Food & Beverage | Pay at Counter, Debit/Credit Card, QR Payment | Counter: pending/not paid; card/QR: approved demo transaction |
| Retail | Pay at Counter, Debit/Credit Card, QR Payment | Counter: pending/not paid; card/QR: approved demo transaction |
| Services future flow | Pay at Counter only | Not customer-accessible in this release |

Confirmation creates a local `ORD-xxxx` reference and freezes the current
items, prices, charges, payment label, business details, and Malaysia-time
timestamp in a receipt snapshot. **View receipt** opens a thermal-style local
preview. The dialog offers **Close receipt**, with no Print button or physical print job.
Back to home clears the in-memory customer session.

## 7. Staff Settings

After a valid staff PIN, staff can open a protected settings hub with:

- Business details and Business mode;
- Catalog & service options, including categories, products, variants,
  add-ons, and local Retail barcode assignments;
- Checkout & receipt, including welcome text, receipt text, table rules, and
  demo tax/service-charge rates;
- Printer preferences, Connections, and Device & diagnostics.

Forms use **Apply changes** to update the configuration draft. **Save changes**
persists that draft locally. **Return to kiosk** ends staff access and prompts
to save or discard unapplied/unsaved work. Printer and connection preferences
do not establish hardware connectivity or a backend integration.

The raw staff PIN is never saved. The app stores a salted PBKDF2 verifier and
failed-attempt state separately from the local configuration.

## 8. Future Services capability

Services remains deliberately disabled. Code and assets retained for later
work model salon selections rather than appointments: one service per category,
quantity one, optional add-ons/remarks, and hair-length pricing where offered.
It has no date, time, time slot, staff selector, or `BKG-` reference in the
current intended future demo flow. Do not present it as a released feature.

## 9. Integration boundary

The repository currently persists configuration with local device storage and
uses bundled catalogues. The optional future HTTPS base-URL preference is only
validated and saved; it makes no request. API/database/POS work is proposed in
the companion API roadmap and must not be described as implemented.
