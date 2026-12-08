# MYSZTECH Kiosk — Documentation Index

**Baseline:** v0.4 · **Updated:** 3 December 2026  
**Reference implementation:** Current local Flutter source in `kiosk/`.

## Reading order for project review

| Document | Purpose | Status |
|---|---|---|
| [SRS](MYSZTECH_Kiosk_SRS.md) | Current scope, requirements, and acceptance scenarios | Current demo baseline |
| [User Flow](mts_kiosk_user_flow%20%281%29.md) | Entry, customer buttons/screens, staff settings, checkout | Current demo behavior |
| [SDD](MYSZTECH_Kiosk_SDD.md) | Actual architecture, files, state, storage, guards, test map | Current implementation |
| [UI Style Guide](MYSZTECH_Kiosk_UI_Style_Guide.md) | Shared Flutter colours, typography, layout, and controls | Current source values |
| [Flutter Blueprint](mts_kiosk_flutter_blueprint%20%281%29.md) | Implemented features and staged integration work | Current summary plus future roadmap |
| [API Integration Proposal](mts_kiosk_mvp_api_documentation%20%281%29.md) | Supplied OpenAPI routes, proposed kiosk contract, backend decisions | Future work; not connected |
| [Kiosk API Implementation Plan](KIOSK_API_IMPLEMENTATION_PLAN.md) | Agreed scope, cloud/LAN architecture, acceptance, delivery phases, and verification | Connected release plan; 8 December 2026 |
| [App README](kiosk/README.md) | Run instructions, sample scanner flow, staff storage/recovery notes | Current developer/operator reference |
| [Retail asset notes](kiosk/assets/RETAIL_SAMPLE_ASSETS.md) | Image origins and barcode generation | Supporting asset provenance |
| [Salon asset notes](kiosk/assets/SALON_REFERENCE_ASSETS.md) | Retained Services image origins | Deferred-mode asset provenance |

The existing filenames containing `(1)` are preserved; links point to those
actual files. Share this folder structure so relative document/source links
continue to work.

## Current delivery summary

- Entry: **Splash → Device Home → Open kiosk / Configure settings**.
- Enabled customer modes: Food & Beverage and Retail.
- Retail uses HID barcode/manual-code input and a running basket; the clothing
  sample picker can add sample products directly.
- Services displays Coming soon; retained salon screens do not make it a
  released appointment-booking feature.
- Counter payment is pending; card and QR approval are local simulations.
- Receipts are local previews with Close receipt. Physical printing is absent.
- Settings/catalogues persist on the device. Orders, receipt snapshots, and
  reference numbering are in memory; numbers may repeat after restart.
- API, database, POS settlement, inventory updates, and kitchen dispatch remain
  integration work.

## Revision notes

v0.4 replaces v0.3's direct-to-Welcome startup, Retail product browsing,
single-appointment Services flow, and counter-only description of the demo UI.
The SRS requirement IDs were revised for this baseline; use the v0.4 SDD test
map when tracing them.

The SDD now documents the active ChangeNotifier/enum-navigation implementation,
local stores, Android debug credential-storage policy, and separate legacy
sample flow. The blueprint/API proposal distinguish implemented features from
future contracts. Cross-document links and the README's corrupted trailing
text were repaired. Style measurements were reconciled with Flutter source.

The prototype PDF was excluded from this work and remains an earlier design
artifact. The supplied API JSON was inspected locally for route existence;
no staging call or backend/database change was made.

## Verification scope

This revision is a documentation reconciliation against source and existing
test definitions. Local checks on 3 December 2026 passed for 10 Markdown files:
37 relative links resolve, four JSON examples parse, all 37 listed existing API
operations match the supplied OpenAPI, code fences are balanced, and no NUL or
replacement characters remain. Proposed kiosk endpoints are identified separately.

No application tests were rerun for these documentation-only edits. This review
does not certify production readiness or physical hardware. For application test
commands and hardware-specific limits, see the README and SDD.
