# Receipt lifecycle webhook

MTS POS can notify one configured external endpoint whenever a receipt is
created, updated, refunded, cancelled, or partially refunded. Each delivery is
disabled by default and contains a complete, post-commit receipt snapshot.

## Configuration

Set the following deployment environment values, then clear the configuration
cache and restart the queue worker:

```dotenv
MTS_RECEIPT_WEBHOOK_ENABLED=true
MTS_RECEIPT_WEBHOOK_URL=https://receiver.example.com/webhooks/mts/receipts
MTS_RECEIPT_WEBHOOK_SECRET=replace-with-a-long-random-shared-secret
MTS_RECEIPT_WEBHOOK_QUEUE=default
MTS_RECEIPT_WEBHOOK_TIMEOUT=10
MTS_RECEIPT_WEBHOOK_CONNECT_TIMEOUT=5
```

Only HTTPS callback URLs are accepted. Keep the secret out of source control.

## Delivery contract

- Events: `receipt.created`, `receipt.updated`, `receipt.refunded`,
  `receipt.cancelled`, and `receipt.item_refunded`
- Method: `POST`
- Content type: `application/json`
- Success: any `2xx` response
- Retries: up to five attempts, after 1 minute, 5 minutes, 30 minutes, and 60
  minutes.
- Delivery is at-least-once. The receiver must de-duplicate by
  `X-MTS-Event-Id` (also supplied as `event_id` in the body).

The job only dispatches after the receipt-saving database transaction commits.
It then reloads the receipt with its customer, outlet, and receipt items, so a
callback never contains a partially saved transaction.

### Headers

| Header | Value |
| --- | --- |
| `X-MTS-Event` | The lifecycle event in the JSON body |
| `X-MTS-Event-Id` | Stable UUID for this delivery event |
| `X-MTS-Timestamp` | UTC ISO-8601 timestamp |
| `X-MTS-Signature` | `v1=` followed by the HMAC-SHA256 digest |

The signature input is the exact raw request body, prefixed with the timestamp
and one period:

```text
HMAC_SHA256(secret, "{X-MTS-Timestamp}.{raw request body}")
```

## Payload

Monetary values and quantities are strings so a receiver can retain decimal
precision. Customer data is `null` when no customer was attached to the
receipt. `transaction_reference` is the POS `open_order_name`; the current POS
does not have a separate canonical order ID.

```json
{
  "event": "receipt.created",
  "event_version": "2",
  "event_id": "f78bc278-dc32-41f4-af53-cbd107c8c9df",
  "occurred_at": "2026-08-28T16:13:08+08:00",
  "data": {
    "receipt": {
      "id": "01m13pw1httarje1d9rm68r2m7",
      "number": "INV001-000220",
      "status": { "code": "1", "name": "sale" },
      "transaction_reference": "Order - 16:12",
      "payment": { "method": "QR Pay", "amount_received": "2.00" },
      "totals": {
        "gross_sale": "2.00",
        "discount": "0.00",
        "tax": "0.00",
        "total": "2.00"
      },
      "items": [
        {
          "name": "Teh",
          "quantity": "1.000",
          "unit_price": "2.00",
          "net_sale": "2.00"
        }
      ]
    }
  }
}
```

For `receipt.item_refunded`, `data.change.receipt_item_ids` identifies the
refunded line items. The `data.receipt` object always remains a complete,
freshly loaded snapshot, so receivers do not need to fetch missing lines.
