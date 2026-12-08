# Kiosk API integration checklist

Status: **Review and planning only. No API integration has been implemented or verified by this document.**

This checklist compares the existing MTS POS API reference with the current MYSZTECH kiosk demo. The supplied `API Kiosk.json` describes the POS API. Routes under `/v2/kiosk/...` in `mts_kiosk_mvp_api_documentation (1).md` are proposals, not confirmed existing endpoints.

## 1. Confirm with the backend developer first

- [ ] Obtain the current API specification and representative staging responses for the intended company and outlet.
- [ ] Confirm how a kiosk is enrolled, authenticated, assigned to an outlet and granted only the permissions it needs.
- [ ] Confirm how to create a complete F&B or retail order in the POS, including line items, variants, modifiers, remarks, table and order type.
- [ ] Ask whether `/v2/sync/pending-changes` is intended and safe for kiosk order creation. Its presence alone does not confirm a complete order-submission contract.
- [ ] Confirm how a cashier finds an order and how an F&B order reaches the kitchen.
- [ ] Confirm how prices, taxes, discounts, availability and the final total are validated by the backend.
- [ ] Confirm payment provider, card-terminal integration, QR payment initiation and how a payment result is verified.
- [ ] Confirm how to recover an order after a timeout without submitting a duplicate, including the idempotency and lookup rules.
- [ ] Confirm which receipt is official, where payment status is stored and whether physical printing is required.
- [ ] Agree on network-failure and offline behavior; do not assume a kiosk can accept orders while disconnected.

## 2. Existing API features to evaluate for reuse

These endpoints are documented in the supplied OpenAPI file, but their exact responses, permissions, filtering and business rules still need verification.

| Kiosk need | Existing endpoints or fields |
| --- | --- |
| Outlet and device | `GET /v2/outlets/list`, `GET /v2/pos-devices/list` |
| Products and categories | `GET /v2/items/list`, `GET /v2/items/{id}`, `GET /v2/categories/list` |
| Outlet product and pricing | `GET /v2/item-outlet/list`, `GET /v2/item-outlet-prices/list` |
| Product pictures | `GET /v2/item-representations/list`; confirm image URL access and lifetime |
| Variants and retail barcodes | `GET /v2/variant-options/list`; item and variant barcode fields |
| F&B modifiers | `GET /v2/item-modifiers/list`, `GET /v2/modifiers/list`, `GET /v2/modifier-options/list` |
| Inventory | `GET /v2/inventories/list`, `GET /v2/inventory-outlet/list` |
| Dine-in, takeaway and tables | `GET /v2/order-options/list`, `GET /v2/tables/list` |
| Taxes | `GET /v2/taxes/list` and the item, category, outlet and order-option tax relationships |
| Available payment methods | `GET /v2/payment-types/list`, `GET /v2/outlet-payment-types/list` |
| Sales and receipts | `GET /v2/sales/list`, `GET /v2/sale-items/list`, `GET /v2/receipts/list`, `GET /v2/receipt-items/list` |
| Licence and staff login | `POST /v2/validate-license-key`, `POST /v2/login`, `POST /v2/login-pin` |

Payment-type lists are configuration data: they do not by themselves charge a card, create a payable QR or confirm settlement.

## 3. Add to the Flutter kiosk app

### Connection and security

- [ ] Add an API client with agreed timeouts, error handling and secure transport.
- [ ] Implement the agreed device enrolment, credential storage, renewal and outlet assignment.
- [ ] Restrict access to data required by the kiosk. Do not expose unnecessary staff details or product cost data to customers.
- [ ] Show connection and authentication problems clearly, with a safe staff-assistance path.
- [ ] Keep demo mode visibly separate from a connected production mode.

### Catalogue, F&B and retail

- [ ] Implement a backend catalogue repository instead of relying only on local demo products.
- [ ] Load and map categories, outlet items, prices, image URLs, availability, variants and modifiers.
- [ ] Preserve backend IDs for items, variants, modifier groups and options in products and cart lines.
- [ ] Apply the agreed outlet-price and availability rules; handle pagination and nullable fields.
- [ ] Handle product image loading, caching and fallback images.
- [ ] Map F&B dine-in/takeaway and table selection to the POS order-option and table IDs.
- [ ] Match both item-level and variant-level barcodes in retail; add the exact scanned variant and its correct price to the basket.
- [ ] Define catalogue refresh, caching and behavior when an item or price changes.

### Checkout, payment and receipt

- [ ] Validate the basket and final total with the backend before order confirmation.
- [ ] Submit the order with the agreed identifiers and obtain a backend order reference.
- [ ] Handle changed prices, unavailable items, validation errors and interrupted submissions.
- [ ] Persist and recover an unresolved submission using the agreed idempotency and lookup mechanism; prevent duplicate orders.
- [ ] Implement the agreed pay-at-counter flow and display the real pending status.
- [ ] Integrate the selected card terminal and QR payment provider; display success only after a verified result.
- [ ] Build the customer receipt from the accepted order and payment data and distinguish an unpaid order slip from a paid receipt.
- [ ] Integrate and test physical printing separately if it is required.

### Testing and operations

- [ ] Test both modes with real staging examples, including outlet-specific prices, modifiers, product images and variant barcodes.
- [ ] Test unavailable items, changed totals, invalid tables, expired credentials and network loss at every submission stage.
- [ ] Test duplicate taps, retries and app restarts to verify that one attempt cannot create duplicate orders.
- [ ] Test successful, failed, cancelled and unknown card/QR payment outcomes with the payment provider's test environment.
- [ ] Test hardware: scanner, terminal, network, printer and receipt paper, as applicable.

## 4. Backend capabilities to confirm or add

These may already exist outside the supplied reference. Agree on the existing solution before building new routes.

- [ ] Scoped kiosk device enrolment, authentication and outlet configuration.
- [ ] A reliable way to retrieve the outlet catalogue and its current rules.
- [ ] Server-authoritative basket validation and price/tax calculation.
- [ ] Order submission and a backend-generated order reference.
- [ ] Idempotent submission and lookup/recovery after a timeout.
- [ ] POS cashier lookup and F&B kitchen-dispatch behavior.
- [ ] Payment initiation and verified payment status for the selected card/QR provider.
- [ ] Order/receipt retrieval with authoritative settlement status.
- [ ] Defined access controls, error responses, pagination, refresh and availability rules.

## 5. Suggested implementation order

1. Agree on device authentication, outlet scope and the real order contract with the backend developer.
2. Integrate read-only catalogue data, images, options and barcode mapping in staging.
3. Integrate basket validation and order submission with Pay at Counter; verify that the POS and cashier receive the order.
4. Add and test real card and QR payments with the selected provider.
5. Test receipts, hardware, failure recovery, permissions and production deployment.

Services remains **Coming soon** in the current app. The older API documentation describes appointment bookings, which does not match the latest on-hold Services direction; revisit its requirements before integrating it.

The kiosk currently uses local demo data and simulated card/QR payments. No separate kiosk database is automatically required if the existing backend owns the authoritative data; discuss any local cache and offline requirements with the backend developer.
