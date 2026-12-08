# MYSZTECH Universal Kiosk

## Software Design Document — As-Built Demo

**Document version:** 0.4 · **Status:** Current implementation · **Date:** 3 December 2026  
**Platform:** Flutter/Dart for Android  
**Companions:** [SRS](MYSZTECH_Kiosk_SRS.md) · [Current User Flow](mts_kiosk_user_flow%20%281%29.md) · [API roadmap](mts_kiosk_mvp_api_documentation%20%281%29.md)

## 1. Design baseline

The running kiosk is a Flutter application with local demo data. `KioskApp`
composes a `UniversalKioskViewModel` and owns Splash and Device Home entry.
The view model extends `ChangeNotifier`; `AnimatedBuilder` refreshes the UI.
There is no live API adapter, database, payment gateway, POS connection, or
physical printer implementation.

```mermaid
flowchart TD
  A[main.dart] --> B[KioskApp]
  B --> C[Splash and Device Home]
  B --> D[UniversalKioskPage]
  D --> E[UniversalKioskViewModel]
  E --> F[Local catalogue repository]
  E --> G[Device settings store]
  E --> H[StaffAccess and credential store]
  E --> I[DemoReceiptSnapshot]
  I --> J[Receipt preview]
```

Food and Retail are enabled customer modes. Services is disabled by the
`servicesEnabled = false` default and is retained for future work and regression
tests. There is no environment switch that currently enables live data.

## 2. Actual source structure

Paths below are relative to `kiosk/`.

| Source | Responsibility |
|---|---|
| `lib/main.dart` | Entry point; registers the bundled font licence and opens KioskApp. |
| `lib/app/kiosk_app.dart` | Dependency composition, initialization, splash, Device Home, PIN entry from Device Home. |
| `lib/ui/features/universal_kiosk/universal_kiosk_view_model.dart` | Customer screen/history state, cart, local configuration, guards, activation, checkout snapshot. |
| `lib/ui/features/universal_kiosk/universal_kiosk_page.dart` | Food, shared review/payment/completion, first setup, and retained Services screens. |
| `lib/ui/features/universal_kiosk/kiosk_entry.dart` | Splash and Device Home presentation. |
| `lib/ui/features/universal_kiosk/kiosk_welcome.dart` | Saved-mode Welcome and logo gestures. |
| `lib/ui/features/universal_kiosk/retail_self_checkout.dart` | HID input capture, running basket, manual-entry and sample dialogs. |
| `lib/ui/features/universal_kiosk/staff_settings.dart` | Protected settings hub, forms, save/discard UI, device preferences. |
| `lib/ui/features/universal_kiosk/kiosk_receipt.dart` | Receipt preview, Close receipt action, and sample receipt. |
| `lib/ui/core/` | Shared brand/theme, responsive layout, money formatting, and previews. |
| `lib/data/repositories/universal_catalog_repository.dart` | Bundled catalogue fixtures. |
| `lib/data/repositories/kiosk_settings_store.dart` | Local configuration storage and memory test adapter. |
| `lib/data/repositories/*staff_credentials_store.dart` | Secure-storage, Android debug compatibility, and memory credential adapters. |
| `lib/data/services/device_settings_service.dart` | Platform-channel shortcuts to Android Wi-Fi, Bluetooth, and print settings. |
| `lib/domain/models/` | Products/cart, charge/receipt, Retail barcode/sample, device preferences, salon references. |
| `lib/domain/services/staff_access.dart` | PIN verification, failed-attempt counter, and cooldown. |
| `lib/domain/services/retail_sample_label_export.dart` | Deterministic HTML/SVG barcode-sheet generator. |

The older `ui/features/order_flow/`, `CatalogRepository`, `CheckoutRepository`,
and `MockKioskService` form a separate sample flow. They are not composed by
the active `KioskApp`. In particular, adding an HTTP implementation to the old
`CheckoutRepository` would not connect the current universal checkout by itself.

## 3. Entry, navigation, and guards

The default app shows a minimum 1.4-second splash and waits for initialization.
It opens Device Home after valid initialization. Recovery supersedes Device Home
if saved configuration or credentials cannot be verified.

| Action | Guard | Destination |
|---|---|---|
| Open kiosk | Valid activated configuration | Customer Welcome for saved mode |
| Configure settings on new device | Genuinely unconfigured state | Guided setup |
| Configure settings after activation | Existing shared six-digit PIN | Staff Settings hub |
| Start on Customer Welcome | Saved mode available | Food order type or Retail scan workspace |
| Hold Welcome logo | Staff PIN verification | Staff Settings |
| Tap Welcome logo | Staff PIN verification | Device Home with fresh customer session |
| View receipt | Confirmation snapshot and receipt enabled | Local receipt dialog |
| Back to home | Customer action | Saved-mode Welcome; clears customer state |

`UniversalScreen` and a private history list drive navigation. The app does not
use go_router or named page routes. `canOrder`, `canEditConfiguration`, staff
session checks, and configuration validation protect transitions and mutations.
A shared PIN does not imply separate administrator and staff roles.

The customer header logo within an order also resets the session to Customer
Welcome. Returning to Device Home uses the Welcome-logo PIN action.

## 4. Customer flow implementation

### 4.1 Food

`startMode(food)` clears the draft and opens order type. Dine-in optionally
opens table entry. A valid table or Takeaway opens the menu. Product details
capture a variant, add-ons, remarks, and quantity. New lines return to browsing;
editing an existing line returns to summary. Review can remove or edit lines
before payment.

### 4.2 Retail

`RetailSelfCheckout` renders the `retailCatalog` screen state as a scan workspace.
It has no customer product grid, category filter, or search. Its scoped keyboard
handler buffers printable characters and accepts Enter, numpad Enter, or Tab
after a code. Manual-entry and sample dialogs pause capture.

`scanRetailItem` looks up exact local codes. Plain items add or increment a
matching basket line; items with variants open options. Identical Retail
customizations merge, while differing choices remain separate. The optional
paper bag is a single RM0.50 line and is removed when no merchandise remains.

The Sample items picker uses isolated clothing fixtures. Starting sample mode
requires an empty basket. It can add sample items directly; printed labels and
manual sample-code entry can then use that session catalogue.

### 4.3 Checkout and receipt

`CheckoutAmounts` calculates all money in integer sen. The subtotal includes
base prices, variant charges, and add-ons multiplied by quantity. Tax and service
charge each apply independently to the subtotal and round half-up once.
Configured rates are local demo rates, not backend tax rules.

Food and Retail offer `payAtCounter`, `card`, and `qr`. Confirmation is synchronous:
`completePayment()` generates an `ORD-xxxx` reference and freezes a
`DemoReceiptSnapshot`. Counter shows pending; electronic methods show demo
approval. There is no submission, payment verification, stock update, or cashier
lookup.

The reference sequence starts at 104 in each new view-model instance; the first
completed reference is `ORD-0105`. The sequence is not persisted and can repeat
after a process restart. It must not be used as a production order identifier.

The snapshot holds immutable line/add-on lists, charge totals, business details,
payment label, and a timestamp displayed at UTC+08:00. It is held only in memory.
The current receipt dialog offers **Close receipt**; no Print action or print
adapter is connected.

### 4.4 Services retained implementation

Services is disabled in normal composition. When explicitly enabled in tests,
the retained salon flow allows one service per category at quantity one, with
variants/add-ons and remarks. It does not collect appointment date/time.
Legacy scheduling data remains readable for configuration compatibility.
Normal customer operation displays Coming soon.

## 5. Models and persistence

| Data | Actual representation | Lifetime/storage |
|---|---|---|
| Configuration | JSON with `configVersion: 2`, credential binding, activation, business fields, mode, categories/catalogues, charges, table/receipt and device preferences | `SharedPreferencesAsync`, key `mysztech.universal-kiosk.settings.v1` |
| Customer draft | `UniversalProduct`, `KioskOption`, `CartLine` and view-model fields | Memory; cleared on home/reset/restart |
| Receipt | `DemoReceiptSnapshot` and `CheckoutAmounts` | Memory; frozen at confirmation |
| PIN verification data | Salted PBKDF2-HMAC-SHA256 verifier, iteration count, failures, blocked-until | Separate credential adapter |
| Staff session | Verified flag and configuration draft/baseline | Memory; ends on staff exit/restart |
| Future API attempt/quote | No active implementation | Proposed in API roadmap |

The active product options have names and surcharges, not backend option IDs.
The active CartLine has no stable backend line ID. An API adapter will need
explicit identity mapping.

Android debug builds default to app-private compatibility credential storage.
Only salted verifier metadata is saved in the app sandbox; it is not encrypted
or hardware-backed. Profile/release select the protected-storage adapter.
Compatibility is debug-only and does not silently replace existing protected
credentials. See the [README](kiosk/README.md) for launch/recovery instructions.

## 6. Staff configuration transaction

Forms update a configuration draft. Apply changes returns to the settings hub.
Catalog item dialogs save into the draft, and the hub Save changes publishes the
configuration locally without ending staff access. Leaving an unapplied form or
exiting with unsaved changes prompts for a decision. An unapplied form must be
applied or cancelled before the draft can be saved.

Configuration and PIN credentials are separate writes, not one database
transaction. Initial activation writes the verifier before configuration.
Partial/corrupt state is rejected on restart; there is no guaranteed atomic
cross-store activation or automatic PIN recovery.

Printer settings store transport, label, host/port, 58/80 mm preview width, and
1–3 copies. Connections store device name, optional outlet code, and optional
future HTTPS backend URL. These preferences do not establish connections.
Android shortcuts merely open supported system settings.

## 7. UI implementation

`universal_brand.dart` supplies the shared colour, typography, control, and
layout tokens. Inter is bundled in `assets/fonts/`.
`KioskReachStage` supports portrait banners, scrolling, and keyboard-aware
workspace sizing. Food uses responsive grid/category controls; Retail has its
own scanner/basket layout. Current measurements are recorded in the
[UI Style Guide](MYSZTECH_Kiosk_UI_Style_Guide.md).

## 8. Verification and traceability

The v0.4 SRS replaces the v0.3 requirement numbering and acceptance baseline.
Use the following current source/test map when reviewing a requirement.

| SRS scope | Representative tests under kiosk/test |
|---|---|
| FR-01–04: startup/setup | kiosk_startup_test.dart, kiosk_welcome_test.dart, services_coming_soon_test.dart |
| FR-05–06: Food/table/cart | table_number_input_test.dart, food_demo_categories_test.dart, ui/features/universal_kiosk/universal_kiosk_view_model_test.dart |
| FR-07–08: Retail | retail_barcode_test.dart, retail_self_checkout_test.dart, retail_demo_items_test.dart |
| FR-09–12: charges/checkout/receipt | retail_payment_methods_test.dart, kiosk_receipt_test.dart, domain/models/checkout_receipt_test.dart |
| FR-13–15: staff/configuration | staff_settings_test.dart, ui/features/universal_kiosk/staff_access_test.dart, ui/features/universal_kiosk/device_configuration_test.dart |
| Responsive layout | kiosk_reach_layout_test.dart, universal_setup_layout_test.dart |

This is a test inventory, not a statement that every acceptance scenario passed
on physical hardware. Services regression tests may explicitly enable the
retained flow. Commands from `kiosk/`:

```powershell
flutter analyze
flutter test
```

No current unit/widget test establishes a live API, real payment, physical print,
scanner hardware, or managed Android kiosk deployment.

## 9. Future integration boundary

Add approved interfaces and adapters to the active universal flow for device
authorization, catalogue/configuration reads, quotes, idempotent submission,
recovery, verified payment status, and printing. Keep customer reset separate
from unresolved production attempt recovery. The [API roadmap](mts_kiosk_mvp_api_documentation%20%281%29.md)
records proposals and decisions required before implementation.
