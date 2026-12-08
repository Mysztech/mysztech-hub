# MYSZTECH Universal Kiosk — Implementation and Integration Blueprint

**Document version:** 0.4 · **Status:** Current implementation summary and future roadmap · **Date:** 3 December 2026  
**Platform:** Flutter/Dart on Android kiosk/tablet  
**Companions:** [SRS](MYSZTECH_Kiosk_SRS.md) · [SDD](MYSZTECH_Kiosk_SDD.md) · [User Flow](mts_kiosk_user_flow%20%281%29.md) · [API proposal](mts_kiosk_mvp_api_documentation%20%281%29.md)

## 1. Baseline

The local Flutter app is the current behavioral reference. Earlier browser
prototype and PDF screens do not define acceptance for this revision.
The PDF prototype is excluded from this documentation reconciliation.

| Area | Implemented now | Future work |
|---|---|---|
| Entry | Splash → Device Home → Open kiosk/Configure settings | Managed Android deployment policy |
| Food | Order type, optional table, menu/options, cart, review | Authoritative catalogue/pricing, submission, stock |
| Retail | HID barcode/manual entry, sample picker, basket, review | Outlet SKU/inventory integration |
| Services | Coming soon; code/assets retained | Product decision before release |
| Payment | Counter pending; simulated card/QR approval | Verified POS/provider settlement |
| Receipt | Frozen local preview with Close receipt | Official accepted snapshot and physical print |
| Staff | Shared PIN, protected local draft/save/discard | Agreed production authorization and roles |
| Data | Bundled fixtures and local device settings | Approved API/backend/database design |

## 2. Customer flows

Food: **Welcome → Start order → Dine-in/Takeaway → optional table entry →
Menu → Item customization → Order summary → Payment → Confirmation**.

Retail: **Welcome → Start checkout → Scan your items → Basket → Review &
checkout → Payment → Confirmation**. Manual-code entry and the Sample items
picker are available from the scan workspace. Retail has no customer product
grid/category rail/search.

Both enabled modes expose **View receipt** when enabled and **Back to home** to
clear the customer session. Counter payment remains pending. Card/QR approval
is simulated and clearly marked as a demo. No order reaches a server or cashier
lookup system.

Services is not available for new mode selection or customer checkout.
Retained salon code uses one selection per category and no appointment date/time.

## 3. Setup and staff maintenance

First-time setup begins from Device Home → Configure settings. It guides the
operator through business details, Food/Retail mode, catalogue, checkout/receipt,
and review plus creation/confirmation of a six-digit shared staff PIN.
Activation saves local configuration and opens the saved-mode Welcome.

On later launches, Device Home appears first. Configure settings requests the
existing PIN. Welcome also supports hold-logo staff entry and tap-logo/PIN
return to Device Home. Five failed PINs produce a 30-second persisted cooldown.
There are no separate admin/staff roles or default PIN.

Staff use a hub for business, mode, catalogue, checkout/receipt, printer,
connection, and diagnostic sections. Apply updates a draft; Save changes
persists it. Exit prompts protect unapplied/unsaved work. No reset-to-demo,
clear-data, or PIN-recovery button is part of the current UI.

## 4. Actual architecture

The active composition is:

```text
main.dart
  → KioskApp (startup and Device Home)
    → UniversalKioskPage
      → UniversalKioskViewModel (ChangeNotifier)
        → LocalUniversalCatalogRepository
        → DeviceKioskSettingsStore (SharedPreferencesAsync)
        → StaffAccess and credential adapter
        → DemoReceiptSnapshot / CheckoutAmounts
```

The app uses enum/history navigation and Flutter AnimatedBuilder.
Riverpod, go_router, and Dio are not part of the active implementation.
The older OrderFlow/MockKioskService sample is separate; its repository
interfaces do not automatically connect the universal checkout.

See the SDD for actual files, persistence lifetimes, staff-storage limitations,
and the test inventory. Reuse existing boundaries before adding packages.

## 5. Money, receipt, and persistence

All money uses integer sen. Per-unit base price, variant surcharge, and add-ons
are multiplied by quantity. Tax and service charge each apply independently to
the full subtotal and round half-up once. Both default to 0% and are editable
demo rates. With both at 0%, RM15.90 plus RM2.00 cheese totals RM17.90.

Receipt snapshots freeze current amounts and details. They remain in memory;
there is no local order-history database. Reference numbering resets with a
new view model and cannot serve as a production unique ID.

Business settings/catalogues persist separately from the salted PIN verifier.
The Android debug compatibility store is app-private and not encrypted;
profile/release use the protected-storage adapter. Cross-store activation is
not an atomic database transaction. Invalid saved combinations remain in recovery.

## 6. API/backend roadmap

The [API proposal](mts_kiosk_mvp_api_documentation%20%281%29.md) distinguishes
routes listed in the supplied [OpenAPI JSON](API%20Kiosk.json) from unapproved
kiosk endpoint proposals. No staging access was tested during this update.

| Stage | Deliverable | Dependency |
|---|---|---|
| Current local demo | Food/Retail flow, protected settings, receipt preview | Existing Flutter repository |
| Contract agreement | Scope, auth, catalogue ownership, quote/order/payment rules | Senior/backend/POS review |
| Read integration | Device config and outlet catalogue/SKU mapping | Approved payloads and access |
| Transaction integration | Quote, idempotent submit, recovery, accepted snapshot | Backend support and test records |
| Settlement/hardware | Cashier lookup, approved real payments, physical printing | POS/provider and target hardware |
| Pilot | Restart, kiosk lock/exit, updates, failure recovery | Deployment and operations policy |

No database engine or schema is selected here. Agree backend persistence with
the backend team; the Flutter client should consume the approved API.

## 7. Verification and release decisions

Review current-app acceptance against SRS v0.4. Run relevant tests from
`kiosk/`, and record the actual result rather than treating a checklist as proof.
Verify real scanner, printer, device mount/reach, managed Android mode, staging
auth, retries, settlement, and dispatch separately before live deployment.

Remaining decisions include Services scope, first live payment methods,
catalogue editing authority, server tax/rounding rules, stock allocation,
submission recovery, official receipt ownership, kitchen dispatch timing,
production operator authorization, and device-management policy.
