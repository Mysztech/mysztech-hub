# Kiosk API Implementation Plan

**Version:** 1.0  
**Date:** 8 December 2026  
**Status:** Ready for technical discovery and phased implementation  
**Applies to:** Laravel backend, MTS POS app, and Flutter kiosk app  
**Companions:** [Documentation index](DOCUMENTATION_INDEX.md), [SRS](MYSZTECH_Kiosk_SRS.md), [API proposal](mts_kiosk_mvp_api_documentation%20%281%29.md), [integration checklist](KIOSK_API_INTEGRATION_CHECKLIST.md)

## 1 Purpose and delivery outcome

Deliver Food and Retail kiosk ordering that reaches the existing POS reliably through either the internet or the outlet LAN. Customers receive a durable order reference, staff can accept orders automatically or manually, and the cashier settles them through the POS using its configured payment methods.

Use the POS order model, outlet data, and settlement workflow. Add a small ordering boundary for device access, incoming orders, acceptance, and recovery. Keep transport concerns out of pricing, acceptance, and sale creation. Release only after cloud and LAN attempts produce the same order, totals, and effects under retries and restarts.

This plan extends the v0.4 local-demo documents. The earlier proposed endpoints are design input; the contract below takes precedence for the connected release. Existing demo implementation claims do not establish connected behavior.

## 2 Confirmed product decisions

| Area | Agreed behavior |
| --- | --- |
| Customer modes | Food and Retail. Services stays unavailable. |
| Kiosk payment | Pay at counter only. The cashier may use cash, card, or any payment method configured in the POS. |
| Acceptance | Support automatic acceptance and acceptance by POS staff. The same order-handling model must support future QR and online channels. |
| Manual confirmation | Show a reference immediately after durable storage, with a pending status until staff accept or reject it. |
| Connectivity | Use internet or a paired POS LAN address. If neither usable path exists, block new submissions. |
| Internet outage | An available paired POS may store and process orders locally, then synchronize them when internet returns. |
| Catalogue | Use outlet products, setup, prices, and current POS availability rules. Future availability improvements must feed both POS and kiosk. |
| Management | Provide kiosk management, device settings, and slideshow configuration. |
| Validation environment | Staging is available for end-to-end testing. |

The kiosk may cache presentation data and retain a recovery record. It must never claim that an order was received based only on a locally queued kiosk request.

## 3 Existing implementation and reuse boundaries

The following files identify current integration points. They are references to inspect during implementation, not APIs that can be reused without checking their behavior.

| Existing code | Relevant behavior and implication |
| --- | --- |
| [`routes/v2/api.php`](../../routes/v2/api.php) | POS routes use Sanctum. Create a dedicated kiosk route group and explicitly prevent kiosk tokens from inheriting POS or back-office access. |
| [`SaleController`](../../app/Http/Controllers/api/v1/SaleController.php) | Provides sale reads; the list filters out charged sales. It is not an authoritative kiosk order-creation contract. |
| [`Sale`](../../app/Models/Sale.php) | Holds open-sale data and embedded item/modifier snapshots. Preserve existing identifiers and required fields when creating a POS sale. |
| [`Receipt`](../../app/Models/Receipt.php) | Represents settlement and official receipt data. An unpaid kiosk slip must not create a paid receipt. |
| [`ItemOutletPriceService`](../../app/Services/ItemOutletPriceService.php) | Resolves outlet/variant prices. A missing strict outlet price can resolve to `null`; never substitute a price silently. |
| [`PendingChangesService`](../../app/Services/PendingChangesService.php) | Handles generic mobile synchronization. Do not expose this write surface to kiosk devices. Verify its ordering and conflict behavior before extending POS synchronization. |
| [`KitchenDisplayController`](../../app/Http/Controllers/api/v2/KitchenDisplayController.php) and [LAN documentation](../KITCHEN_DISPLAY_API.md) | Supply device-pairing and outlet-scope precedents. The current KDS protocol is an output channel, not an incoming-order protocol. |

In `D:/Projects/MTSMobile`, inspect these existing boundaries:

- `lib/features/sale/data/local/local_sale_repository_impl.dart`: local sale storage, pending-change tracking, and child snapshots. Local child records are snapshotted onto a tracked sale; remotely received snapshots must not be overwritten with incomplete local children.
- `lib/features/sale/domain/usecases/create_new_sale_usecase.dart`: builds a sale model; it does not persist an order transaction by itself.
- `lib/features/order_option/presentation/providers/save_order_providers.dart` and `lib/features/sale/domain/usecases/save_to_*_predefined_order_usecase.dart`: current order-saving paths also interact with inventory, tables, and print caches. Their effects must be traced before reuse.
- `lib/features/inventory/domain/usecases/update_inventory_from_sale_items_usecase.dart`: current inventory effects and outlet tracking.
- `lib/features/kitchen_display/presentation/services/kds_pairing_server.dart`: existing POS LAN listener. Preserve KDS connections and protocol behavior when adding ordering access.
- `lib/core/utils/id_utils.dart`: existing POS IDs are generated as ULIDs despite the helper name `generateUUID`.

The Flutter kiosk source is not in this backend checkout. Locate the active app repository before assigning exact client file edits. Integrate its active universal kiosk flow, not the retained sample checkout described in the SDD.

## 4 Architecture and authority

### 4.1 One assigned POS processes an order

Assign each kiosk to one active POS device in its outlet. That POS is the authority for quotes, acceptance, sale creation, and ordering effects. LAN and cloud are two delivery paths to the same processor. The Laravel backend owns management configuration, enrollment, durable cloud intake, and synchronized order visibility. The POS uses its current outlet data when internet is unavailable.

This is a deliberate initial architecture: cloud availability alone can store a submission, but cannot substitute for the assigned POS processing it. Do not introduce a second independent cloud sale-creation path. Future QR and online channels can submit through the cloud inbox to the same acceptance boundary.

```mermaid
flowchart LR
    M[Kiosk management] --> B[Laravel settings and cloud inbox]
    K[Kiosk app] -->|Paired LAN connection| P[Assigned POS order processor]
    K -->|HTTPS when LAN is unavailable| B
    B <-->|Durable delivery and reconciliation| P
    P --> D[POS local database and pending changes]
    P --> S[Existing cashier settlement]
    P --> J[Existing kitchen routing and print jobs]
    D -->|Synchronize when connected| B
```

Prefer LAN when the paired POS is healthy; use cloud when LAN is unavailable. Select using authenticated capability/health responses, not a generic internet connectivity flag. Transport selection may change between attempts, but the assigned POS, attempt ID, payload, and quote identity cannot change within an attempt.

### 4.2 Connectivity behavior

| Condition | Behavior |
| --- | --- |
| LAN POS reachable; internet available | Quote and submit through LAN; synchronize through the existing POS connection plus the new order reconciliation path. |
| LAN POS reachable; internet unavailable | Quote and submit locally. POS commits the order and synchronization work before acknowledging it. |
| LAN unavailable; kiosk and assigned POS both reach cloud | Cloud relays quote requests and order submissions. The assigned POS processes them and returns durable results. |
| Kiosk reaches cloud; assigned POS is disconnected | An already quoted submission may be stored as `pending_delivery`, subject to expiry. A fresh authoritative quote cannot complete until POS connectivity returns. |
| Neither cloud nor assigned POS is reachable | Disable confirmation, preserve the basket, and show staff assistance. Do not allocate a received-order reference on the kiosk alone. |
| A response is lost | Reconcile the same attempt through either path. A cloud lookup miss does not prove that a LAN submission failed. |

A cloud-stored reference means “received by the ordering system”; it does not mean the POS has received or accepted the order. Display the distinction. Quote and delivery expiry prevent old cloud submissions from unexpectedly reaching the kitchen much later.

### 4.3 One writer and safe reassignment

Persist the assigned POS ID and an assignment version with each quote and submission. Only that POS may report acceptance or import the order into a sale. Resolve retries with that immutable assignment even if device settings later change.

Do not automatically switch an unresolved order to another POS. Version checks in the cloud cannot fence an old POS that is still operating without internet. Reassignment requires reconciliation of old work and a controlled stop or unpairing of the old authority. If it cannot be reached, keep unresolved work blocked for operator recovery. Multi-POS offline failover is outside the first release.

## 5 Order lifecycle

Track delivery, acceptance, and payment separately. Use a monotonic POS revision for processing updates; do not merge them using device timestamps or generic last-write-wins rules.

| Dimension | Values | Owner |
| --- | --- | --- |
| Delivery | `pending_delivery`, `received_by_pos` | Cloud intake, then assigned POS acknowledgment |
| Acceptance | `pending`, `accepted`, `rejected`, `expired` | Assigned POS |
| Payment | `unpaid`, `paid` | Existing POS settlement, mapped to the ordering record |

Cloud intake starts with `pending_delivery` and `pending`. A LAN commit starts with `received_by_pos`; automatic mode can commit `accepted` at the same time. Payment starts `unpaid` in both cases.

### 5.1 Automatic and manual acceptance

Configure an effective acceptance mode for kiosk orders at outlet level: `automatic` or `manual`. Snapshot the configuration revision and effective mode into each quote/order so changing a setting does not retroactively change pending orders. The POS rejects a quote requiring a newer configuration it has not synchronized.

In automatic mode, the POS validates and commits the accepted order, open sale, and required durable effects before confirming acceptance. In manual mode, it first stores an incoming order without creating a chargeable sale or triggering stock/kitchen effects. Staff see it in an incoming-order list and may accept or reject it. Acceptance revalidates the quote and creates the sale once. Conflicting accept/reject actions use a transaction and expected revision so only one can win.

The customer sees the same reference throughout. Display `Waiting for POS connection`, `Pending staff acceptance`, `Accepted — pay at counter`, `Rejected`, or `Expired` according to the actual state. A staff rejection includes a safe customer-facing reason.

### 5.2 Changes, expiry, and settlement

Prices, option validity, availability, and table rules are checked at quote and acceptance. Never silently charge a changed total. If the confirmed quote can no longer be honored, reject the attempt with a reason and let the customer review a new quote and submit a new attempt. Pending orders need a bounded acceptance deadline; determine the quote, delivery, and staff-response durations during Phase 0 and publish them in configuration and responses.

One accepted order maps to one open sale. Settlement uses existing cashier workflows and configured payment methods. Trace split payments, voids, refunds, and deletion of settled open sales before implementing the settlement link; `sale_id` alone may not survive the complete workflow. Preserve order-to-receipt links and derive paid status from verified settlement records, not a kiosk flag or a missing sale.

### 5.3 Kitchen and stock effects

Acceptance timing is separate from payment timing and kitchen dispatch. The product has not yet decided whether Food dispatch occurs on acceptance or settlement. Implement one confirmed policy for the pilot, exposed in the contract; do not infer that automatic acceptance means immediate printing.

Match current POS inventory semantics after tracing all save/charge paths. Do not add a second stock decrement on synchronization or payment. Capture kitchen/print work durably and dispatch after the order transaction commits. Use a stable effect ID to deduplicate retries in software. Physical printer delivery can remain ambiguous after a connection loss; show uncertain jobs to staff rather than promising exactly-once paper output.

## 6 Code organization and maintenance rules

### 6.1 Laravel backend

Follow the project's existing structure:

| Location | Responsibility |
| --- | --- |
| `app/Http/Controllers/api/v2/Kiosk/` | Device config, catalogue/read projection, quote relay, submission, recovery, and scoped order reads. Thin HTTP adapters. |
| `app/Http/Requests/v2/Kiosk/` | Explicit input schemas, bounds, and request authorization. |
| `app/Http/Resources/v2/Kiosk/` | Stable public projections and existing response-envelope conventions. |
| `app/Http/Middleware/` and policies | Authenticate kiosk identity, enforce assignment/scope, and exclude device credentials from unrelated routes. |
| `app/Services/Ordering/` | Cloud intake, delivery/reconciliation, and allowed transitions for the cloud projection. Add focused services only when a phase needs them. |
| `app/Models/` and migrations | Kiosk devices, quotes, incoming orders, revisions, and durable delivery records. |
| Customer Filament resources | Outlet-scoped kiosk management, provisioning, settings, and operational visibility. |

Reuse Eloquent and existing storage/authentication facilities. Avoid repository wrappers around every model, a generic workflow engine, and a new service container. Business transitions must not be duplicated across controllers or Filament actions.

### 6.2 POS app

Create `lib/features/ordering/` using the POS feature conventions: `data` for local/remote storage and transport, `domain` for validated commands and use cases, and `presentation` for incoming-order UI and providers. Use existing dependency injection and state-management conventions.

Both LAN and cloud adapters call the same quote, receive, accept, and reject use cases. A dedicated sale adapter maps accepted channel orders into the existing sale/item/modifier models. It must not drive customer-facing providers, depend on whichever basket the cashier has open, or reset the cashier's current work.

Reuse existing sale calculations and effects only after they can run with explicit outlet/device/operator context and a shared database transaction. If an existing method catches a required-write failure and continues, the ordering path cannot treat that call as a successful durable acceptance. Extract the smallest reusable boundary needed; keep unrelated POS flows stable.

### 6.3 Kiosk app

Add typed API models and a small ordering client to the active app. Keep LAN/cloud selection in transport adapters and keep submission/recovery state outside widget code. Retain the current application architecture unless an actual integration need requires a change.

Persist only unresolved-attempt recovery data before sending: attempt ID, assigned POS/version, quote identity, canonical request, and latest known outcome. Keep it separate from the customer basket reset. Do not persist PINs, staff credentials, or payment data in this record. Poll only the current customer's order; clear display state on home/idle reset without deleting unresolved recovery work.

## 7 Persistence and transaction design

The following are proposed storage responsibilities. Final migration fields depend on Phase 0, especially staff attribution, sale numbering, and settlement links.

| Record | Required contents and constraints |
| --- | --- |
| Kiosk device | Server ID, installation identity, company/outlet, assigned POS/version, enabled state, credential/pairing lifecycle, validated settings, configuration revision. |
| Quote | Stable quote ID, kiosk and POS assignment, canonical basket, calculated snapshot, effective rules/configuration revision, expiry, result/error. Cloud requests may be pending while POS computes them. |
| Channel order | Stable order/attempt ID, `channel=kiosk`, device/outlet/assignment, request fingerprint, quote snapshot, reference, states, deadlines, POS revision, sale/settlement links, rejection reason. |
| Durable delivery records | Command/effect ID, order ID, sequence or cursor, attempt count, next retry, acknowledged revision, safe error. Persist only work that must survive restart. |

Store POS-owned order records and their required outbox work locally, with a cloud projection synchronized by an explicit ordering protocol. Existing sale synchronization may carry the resulting sale, but it must not be the sole source of acceptance/recovery state. Correlate the sale and ordering record independently of arrival order.

Use the existing ULID convention for canonical IDs. Generate the attempt ID once on the kiosk before sending; server-side validation binds it to the authenticated kiosk and outlet. Reusing an ID with another scope or payload is a conflict. Enforce uniqueness in both databases, not just in application checks.

Derive a stable reference from the canonical order ID or assign a collision-safe reference at the first durable intake and retain it everywhere. A simple first implementation is `K-` plus the full ULID, with POS scan/search support. Do not use a resettable counter or truncate an ID and assume uniqueness. The shorter POS running number, if used, is secondary and assigned once by the POS under its existing numbering rules.

For POS receipt/acceptance, commit order identity, state transition, sale and children, required inventory/table mutations, pending synchronization records, and durable effect intents in one SQLite transaction. Pass the transaction executor through required writes; separate repository calls or `Future.wait` do not establish atomicity. Notify providers and dispatch external work after commit.

For cloud intake, commit the idempotency identity, canonical payload, pending state, and delivery work in one database transaction. Claim delivery safely across workers. Acknowledgment means the receiving database committed, not that a WebSocket frame arrived. Restart recovery resumes from persisted records; memory timers are an optimization only.

## 8 API and LAN contract

Publish the full schema and examples before implementation. Keep the existing JSON envelope (`is_success`, `status_code`, `message`, `data`, `errors`) consistent. Return stable machine-readable error codes inside `errors`; never expose raw exception messages.

### 8.1 Cloud operations

All paths below are proposed under `/api/v2`. Management uses authorized staff credentials; customer operations use scoped kiosk credentials; delivery/reporting uses the assigned POS credential with explicit device checks.

| Operation | Purpose |
| --- | --- |
| Staff kiosk CRUD and enrollment challenge | Manage outlet assignment, settings, enable/revoke, and short-lived pairing. |
| `POST /kiosk/device/enroll` | Consume a bounded, single-use enrollment challenge and establish the kiosk identity. |
| `POST /kiosk/device/refresh` | Rotate credentials with defined expiry and retry behavior. |
| `GET /kiosk/device/config` | Return effective outlet/device configuration and assignment revision. |
| `GET /kiosk/catalog` | Return a scoped, versioned projection with stable SKU/option identities. Mark freshness; the assigned POS quote remains authoritative. |
| `POST /kiosk/quotes` | Persist/relay a quote request to the assigned POS. Return `200` when ready or `202` with a durable lookup ID while pending. |
| `GET /kiosk/quotes/{id}` | Recover the result, validation failure, or expiry of the same quote request. |
| `POST /kiosk/orders` | Store a submission idempotently. `201` means newly stored; response fields distinguish delivery and acceptance. |
| `GET /kiosk/submissions/by-client/{attempt_id}` | Recover a device-scoped submission. A miss is not a cross-transport all-clear. |
| `GET /kiosk/orders/{id}` | Read the current customer's scoped order snapshot and status. |
| POS incoming-command fetch and result acknowledgment | Deliver quotes/orders using a durable cursor and ingest POS revisions idempotently. |

Define exact staff-management and POS-delivery paths in the contract phase rather than adding overlapping generic endpoints. Polling with bounded backoff is sufficient initially; real-time notifications may wake a poll but cannot replace durable fetch/acknowledgment.

### 8.2 LAN operations

Define a separately versioned ordering protocol, such as `ordering.v1`, with capabilities, authentication, quote, submission, lookup, and status messages. Reuse verified listener infrastructure where suitable; keep the existing `/kds` route and `kitchen-order.v1` behavior intact. Do not mix customer commands into KDS messages.

Enrollment and LAN pairing require staff authorization and proof of the intended peer. An IP address is a connection address, not identity or authorization. Use authenticated encrypted transport with pinned peer identity for production; define certificate provisioning/rotation during Phase 0. If the POS listener cannot safely provide it, make that an explicit implementation task. Do not copy plain KDS WebSocket transport as a sufficient production security design.

### 8.3 Identity and errors

Use one canonical request format on both paths. Include the attempt ID, quote ID, assignment version, and `pay_at_counter`; prices in a submission are never trusted as authority. Normalize the basket deterministically before hashing, preserve barcode leading zeros, and keep retry identity independent of transport metadata.

| Result | Required behavior |
| --- | --- |
| Same attempt and same payload | Return the original reference and latest known state; no repeated effects. |
| Same attempt and different payload | `409 idempotency_conflict`; preserve the original. |
| Invalid item/options/quantity/table | `422 invalid_selection` with line/field details. |
| Changed rules, price, or availability | Conflict/rejection with a stable reason; require customer review. |
| Expired quote or pending deadline | Explicit expiry; never silently revive the attempt. |
| Stale POS assignment | `409 assignment_changed`; reconcile existing work before creating a new attempt. |
| Invalid/expired credential | `401`; refresh only through the defined device flow. |
| Wrong scope or disabled device | `403` or scoped `404`; no data leakage. |
| Timeout or server failure | Outcome unknown until lookup/retry of the same attempt resolves it. |

Persist pending/rejected outcomes as well as successful ones where necessary to prevent replay from unexpectedly succeeding later. Retain uniqueness records for the supported recovery window; never purge them while related work is unresolved.

## 9 Catalogue, money, and availability

Maintain one outlet-facing rule set across the POS and kiosk. Inventory tracking is not automatically an availability restriction; preserve what the current POS actually permits. Put sellability decisions behind one POS domain boundary so the future availability feature updates both channels.

Expose stable item, SKU/variant, modifier-group, and modifier-option identities. Map barcodes to exact sellable variants. Reject ambiguous duplicate barcode mappings. Validate required modifier counts and that each option belongs to the selected product; an existing option ID from another item is not a valid selection.

Use integer sen for API amounts and exact decimal arithmetic for intermediate percentage calculations. Match POS rounding, included/excluded tax, modifier prices, service charges, and cash rounding at their actual stages. Cash rounding belongs to the POS payment workflow where applicable. Existing models use floating-point fields; define and test a narrow conversion boundary rather than migrating every legacy money field in this feature.

Phase 0 must classify supported products: plain items, variants, modifiers, packaging/combo selections, fractional quantities, discounts, and open-price items. A product requiring unavailable customer input must be excluded with an explicit operator-visible reason, not sold using guessed defaults. Preserve current POS unit/quantity rules; do not assume every Retail quantity is an integer.

Cache catalogue/settings for presentation with a revision and last successful update. Offline LAN operation uses the POS's valid local outlet snapshot. The POS must refuse quotes if mandatory data, setup, or credentials are missing. Media download failures use a fallback image and must not invalidate an otherwise valid order.

## 10 Kiosk management and access control

Add an outlet-scoped Filament kiosk resource using existing customer-panel conventions and policies. Operators can create/pair a device, assign its POS, enable/disable it, inspect connection/sync status, edit device presentation settings, and configure the outlet's kiosk acceptance mode.

Initial presentation settings cover name, Food/Retail mode, welcome content, slideshow assets/order/duration, and relevant receipt-display preferences. Store slideshow assets through the existing media/storage approach with validated types, sizes, ownership, and safe delivery URLs. The device keeps the last complete published asset/configuration set while downloading a new one; avoid partially applied slideshows or settings.

Keep item prices, taxes, catalogue membership, and current availability rules owned by outlet/POS data. Local kiosk edits must not override live prices. Gate future QR/online settings until those channels exist; share acceptance concepts without building their public ordering endpoints now.

Device credentials must not access generic POS sync, staff/customer lists, reports, costs, or other kiosks' orders. Check both company and outlet membership on reads and writes. Test token-type rejection in both directions, including KDS, kiosk, staff, and POS delivery credentials. Scope route binding and storage queries explicitly; do not assume staff-oriented global scopes work for a kiosk identity.

Define offline credential validity and cached revocation behavior. A cloud revocation cannot instantly reach a disconnected POS. Local revocation/unpairing must take effect immediately; remote revocation takes effect on synchronization or credential expiry. Document and test this operational limit.

## 11 Delivery phases and completion gates

### Phase 0 Confirm the existing POS contract

Trace the actual creation, save, sync, restore, charge, split, void, and receipt paths. Record required staff attribution, table/predefined-order behavior, sale numbering, pricing/rounding, stock effects, kitchen triggers, and supported product types. Identify an explicit operator/service attribution for automatic orders; never borrow whichever staff session happens to be open.

Locate the kiosk source and prepare staging devices/data. Resolve Food dispatch timing, pending deadlines, LAN certificate provisioning, and permission names. Run GitNexus query/context/impact on affected backend symbols and report callers, execution flows, and risk before code edits. Confirm index freshness. HIGH/CRITICAL requires a warning; UNKNOWN requires source confirmation. GitNexus is currently unavailable through the local runner because its package is not cached; this remains a code-edit prerequisite, not a passed check.

**Completion gate:** A traced integration map, explicit product decisions, and one staging sale example that the cashier can find and settle. No schema is finalized before this gate.

### Phase 1 Freeze the contract and fixtures

Define OpenAPI schemas, LAN message schemas, state transitions, canonical IDs/fingerprints, errors, quote expiry, submission retention, and authorization. Add shared JSON fixtures for representative catalogue items, quotes, submissions, acceptance, and settlement mapping. Include golden money examples used by POS/kiosk tests.

**Completion gate:** Backend, POS, and kiosk adapters can implement the same examples without interpretation; cloud queuing and POS acceptance are distinct in every response.

### Phase 2 Implement management and secure device access

Add migrations/models, policies, Filament resource, enrollment, credential rotation/revocation, POS assignment, configuration versioning, and slideshow delivery. Add the capability handshake for the paired POS.

**Completion gate:** An outlet operator provisions a kiosk in staging; unauthorized cross-outlet management and kiosk access to POS routes fail. Existing staff and KDS provisioning still work.

### Phase 3 Implement LAN quotes and durable POS intake

Build the POS domain use cases, local order store, transaction-aware sale adapter, and isolated ordering endpoint. Integrate scoped catalogue mapping and authoritative quotation. Implement automatic/manual modes, incoming-order UI, recovery lookup, and acceptance/rejection concurrency.

**Completion gate:** With internet disabled, the kiosk receives a durable reference, POS restarts without losing it, and one accepted order produces one sale and the correct effects. Cashier work in progress survives incoming orders.

### Phase 4 Implement cloud relay and reconciliation

Add cloud quote/order intake, durable POS fetch/acknowledgment, revisioned reporting, explicit sale correlation, and retry/backoff. Preserve original IDs and fingerprints across LAN/cloud switches. Reconcile LAN-origin records without recreating their sales or replaying effects.

**Completion gate:** Lost responses, duplicate workers, network partitions, delayed sync, and simultaneous LAN/cloud retries resolve to one canonical order and one sale. Old revisions cannot overwrite newer POS outcomes.

### Phase 5 Integrate the kiosk customer flow

Connect the active kiosk repository/models and UI. Remove simulated electronic payments from connected checkout, show pending/accepted/rejected/expired states, retain recovery data across restart, and isolate sample products from live mode. Keep customer-session clearing separate from recovery and last-known operational configuration.

**Completion gate:** Complete Food and Retail flows work through each transport, including option mapping, manual approval, cashier settlement, and home/idle reset without cross-customer data exposure.

### Phase 6 Run the pilot and release

Exercise staging hardware and deliberate outages. Record order IDs, expected state, sale/receipt links, stock effects, kitchen jobs, and restart outcomes. Enable the pilot for selected outlet/device assignments. Rollback disables new intake while retaining pending/accepted records, recovery reads, and settlement capability; do not drop data or pending work during rollback.

**Completion gate:** Required automated suites pass and staging operators complete the failure scenarios below. Production enablement follows normal deployment practice and an operational recovery runbook.

## 12 Required verification

| Area | Essential scenarios and assertions |
| --- | --- |
| Isolation | Wrong company/outlet/device, forged assignment, another kiosk's order, disabled device, expired/revoked credential, reused enrollment challenge, and token-type crossover. |
| Catalogue | Strict outlet price missing; variant and item barcodes; leading zeros; ambiguous barcode; required/foreign modifiers; nullable image; unsupported product type; stale configuration. |
| Money | POS-equivalent tax/rounding, included taxes, surcharges, quantity precision, outlet override, zero price versus missing price, and payment-stage cash rounding. |
| Manual mode | Durable pending reference, no early sale/stock/kitchen effects, accept/reject race, duplicate actions, deadline expiry, changed price before approval. |
| Automatic mode | One atomic acceptance and sale, explicit attribution, preserved cashier basket, no false paid state. |
| Transactions | Crash/failure between child writes, sale snapshot, order mapping, inventory records, and outbox insertion; either all required work commits or none does. |
| Retry and failover | Duplicate taps, concurrent requests, response lost after commit, LAN submit followed by cloud retry, cloud submit followed by LAN retry, same ID/different body, and cloud lookup miss after LAN success. |
| Synchronization | LAN-origin order accepted and paid before reconnection, delayed child/sale events, duplicate delivery, out-of-order revisions, worker restart, and old authority during reassignment. |
| Settlement | Cash/card/other configured methods, receipt link, split payment behavior, void/cancellation/refund mapping, and persistence after open-sale removal. |
| Hardware and operations | POS/kiosk restart, IP change, Wi-Fi loss, internet-only failure, POS sleep/backgrounding, full storage, slideshow failures, print uncertainty, and KDS regression. |

Use Laravel feature/service tests for scopes, intake, delivery, and database concurrency. Test locking and uniqueness on the production database engine as well as ordinary test fixtures. Use POS domain/repository tests with a real SQLite transaction boundary, plus focused widget tests for incoming-order actions. Use kiosk client/state tests for recovery and a small number of end-to-end staging flows.

Run the existing relevant POS sale/sync/inventory/printer and backend authentication/sync regression suites after their shared boundaries change. Run framework formatting/static checks appropriate to each edited project. Before committing, run GitNexus `detect-changes --scope all --repo .`; partial/truncated results are unresolved. A documentation-only delivery does not establish application test results.

## 13 Operations and acceptance evidence

Log canonical order/attempt ID, kiosk ID, outlet, assigned POS/version, transport, state/revision, timing, and safe error code. Exclude credentials and unnecessary customer remarks from logs. Staff diagnostics should distinguish POS disconnected, pending delivery, pending acceptance, synchronization backlog, and uncertain print jobs.

Record retry age, oldest pending order, unresolved-attempt count, and failure reasons using existing monitoring facilities. The runbook must explain how to locate an order by reference, resolve an unknown outcome, reject expired work, rotate/unpair a device, recover POS storage, and perform a controlled reassignment. Never recommend clearing app data to fix an unresolved order.

A release is complete when a supported kiosk order is durably stored, reaches its assigned POS once, follows the configured acceptance mode, can be settled by a cashier, and remains recoverable after the tested failures. Record actual evidence for each completion gate; a checklist alone is not a pass.

## 14 Decisions still required before transactional implementation

| Decision | Required resolution |
| --- | --- |
| Food kitchen timing | Dispatch on acceptance or settlement; preserve the chosen POS policy. |
| Automatic-order attribution | Explicit existing staff/service attribution compatible with sale, shift, inventory, and reporting rules. |
| Deadlines | Quote validity, cloud delivery expiry, staff acceptance deadline, and recovery retention. |
| Product coverage | Confirm treatment of packaging/combos, fractional quantities, open prices, and discounts against current POS behavior. |
| Settlement linkage | Prove how one order maps to receipts through split/void/refund workflows. |
| LAN identity | Secure pairing, local certificate trust/rotation, and offline credential validity on target devices. |
| Kiosk source and device | Identify the active Flutter checkout and target staging device for integration. |

The first implementation excludes Services, direct kiosk card/QR charging, independent kiosk offline acceptance, automatic offline POS failover, and a new availability engine. These can be added only when their product behavior and operational requirements are defined.
