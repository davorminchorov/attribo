# 04 — Integration API (Backend-only)

All endpoints are server-to-server. No client-side widget submissions of totals.

## Authentication
Header:
- `Authorization: Bearer <WORKSPACE_SECRET_KEY>`

## Idempotency
- Each write request must include `event_id`.
- Store it as `commission_entries.external_event_id` (or additionally in a dedicated events table later).
- Unique constraint: `(workspace_id, external_event_id)`.

## Endpoints

### 1) Upsert paid order
`POST /api/integrations/orders`

Request body (example):
```json
{
  "event_id": "evt_000001",
  "external_id": "ORDER-12345",
  "occurred_at": "2025-12-24T10:00:00Z",
  "status": "paid",
  "promo_code": "INFLUENCER10",
  "currency": "MKD",
  "subtotal_denars": 12000,
  "discount_denars": 1000,
  "tax_denars": 0,
  "shipping_denars": 200,
  "total_denars": 11200
}
```

Behavior:
- Upsert order by `(workspace_id, external_id)`.
- Set `promo_code_text` to received value.
- If totals inconsistent: set `needs_review=true` (but continue).
- Try attribution using `(workspace_id, promo_code)`.
  - If found & active: create/ensure attribution and create earning ledger entry (idempotent by event_id).
  - Else: mark `unattributed`.

Response (example):

```json
{
  "ok": true,
  "attribution_status": "attributed",
  "needs_review": false,
  "commission_created": true,
  "commission_amount_denars": 850
}
```

### 2) Refund (full or partial)

`POST /api/integrations/orders/{external_id}/refunds`

Request body (example):

```json
{
  "event_id": "evt_000002",
  "refund_id": "rf_001",
  "occurred_at": "2025-12-24T12:00:00Z",
  "currency": "MKD",
  "refunded_denars": 5600
}
```

Behavior:
- Update order status to refunded/partially_refunded.
- If order attributed: create proportional negative adjustment ledger entry.

Response (example):

```json
{
  "ok": true,
  "order_status": "partially_refunded",
  "adjustment_created": true,
  "adjustment_amount_denars": -425
}
```

### 3) Validate promo code (recommended)

`GET /api/integrations/promo-codes/{code}`

Response (example):

```json
{
  "valid": true,
  "status": "active",
  "affiliate_id": "aff_123"
}
```

## Error handling

- Invalid auth → 401
- Missing required fields → 422
- Currency not MKD → 422
- Negative amounts → 422
- Otherwise accept and mark `needs_review` when totals inconsistent
