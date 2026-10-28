# Kitchen Display integration contract

All backend endpoints are below `/api/v2`. POS requests use the existing staff/POS
Sanctum token. KDS requests use only the display token returned during confirmation.

## Local IP pairing

The local connection is initiated by the KDS APK to the POS device. The backend does
not attempt to connect to a private outlet IP.

1. The KDS connects to the POS local pairing endpoint and sends its device ID, nonce,
   short code, IP/port and capabilities.
2. The POS calls `POST /kitchen-displays/pair/start` with that data, its bearer token,
   and its normal `pos-device-id` header.
3. After the operator verifies the short code, the same POS calls
   `POST /kitchen-displays/{id}/pair/confirm` with `code` and `nonce`.
4. The POS returns the confirmation response's display ID, access token, API URL,
   broadcast auth URL and private channel over the existing local connection to KDS.
5. The KDS stores the credential in secure Android storage. All ticket traffic then
   uses backend HTTPS and Reverb; the LAN connection is not the delivery path.

The pairing challenge expires after 10 minutes. Pairing endpoints are rate limited.
A confirmation must come from the same POS device and outlet that started pairing.

## Display setup (POS token)

- `POST /kitchen-displays/pair/start`
- `POST /kitchen-displays/{id}/pair/confirm`
- `GET /kitchen-displays?outlet_id={outletId}`
- `PATCH /kitchen-displays/{id}`
- `DELETE /kitchen-displays/{id}`
- `POST /kitchen-displays/{id}/test`

The start request requires `display_id`, `name`, `host`, `port`, `outlet_id`,
`department_ids`, `nonce`, and `code`. `host` must be an IPv4 or IPv6 address.

## Ticket delivery (display token)

Initial load:

```http
GET /api/v2/kitchen-tickets
Authorization: Bearer {display-token}
```

The response contains active `tickets` and an append-only `next_cursor`. Persist this
cursor only after applying the response. On reconnect or after a realtime message:

```http
GET /api/v2/kitchen-tickets?cursor={next_cursor}&limit=50
```

Apply every returned ticket by ID and persist the new cursor. Incremental responses
include cancelled and served tickets, so a disconnected display can remove stale cards.
Continue while `has_more` is true.

Even while realtime is connected, the APK should request the cursor feed periodically
(recommended every 30–60 seconds). This both repairs any missed broadcast and refreshes
the display's `last_seen_at` value used by the POS test/health view.

Realtime uses `private-kitchen-display-{displayId}` with the display bearer token at
`/broadcasting/auth` (use `kitchen-display-{displayId}` when subscribing through
Laravel Echo, which adds the `private-` prefix). Events are `kitchen-ticket.created`,
`kitchen-ticket.updated`, and `kitchen-ticket.cancelled`. Realtime is a wake-up signal;
the cursor feed remains authoritative.

## Ticket status (display token)

```http
PATCH /api/v2/kitchen-tickets/{ticketId}/status
Content-Type: application/json

{"status":"preparing"}
```

Accepted states are `queued`, `acknowledged`, `preparing`, `ready`, `served`, and
`cancelled`. Repeating the current status is idempotent. Served and cancelled tickets
are terminal.

`POST /kitchen-tickets/{ticketId}/ack` separately records transport delivery and is
also idempotent.

Display credentials cannot call ordinary POS APIs or access tickets belonging to
another display. POS/outlet clients can subscribe to `private-outlet-{outletId}` for
ticket status notifications.
