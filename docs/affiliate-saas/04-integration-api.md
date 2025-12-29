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
  "subtotal": 12000,
  "discount": 1000,
  "tax": 0,
  "shipping": 200,
  "total": 11200
}
```

**Notes**:
- All amounts are in minor units (denars for MKD, cents for USD/EUR)
- `currency` is required and must be one of: MKD, USD, EUR
- Amounts are integers (no decimals)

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
  "commission_amount": 850,
  "commission_currency": "MKD"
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
  "amount": 5600
}
```

**Notes**:
- `amount` is in minor units (denars/cents)
- `currency` must match the original order currency

Behavior:
- Update order status to refunded/partially_refunded.
- If order attributed: create proportional negative adjustment ledger entry.

Response (example):

```json
{
  "ok": true,
  "order_status": "partially_refunded",
  "adjustment_created": true,
  "adjustment_amount": -425,
  "adjustment_currency": "MKD"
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
- Invalid currency (not MKD, USD, or EUR) → 422
- Negative amounts → 422
- Currency mismatch on refunds → 422
- Otherwise accept and mark `needs_review` when totals inconsistent

## Multi-Currency Support

- **Supported currencies**: MKD (Macedonian Denar), USD (US Dollar), EUR (Euro)
- **Amount format**: All amounts are integers in minor units (denars for MKD, cents for USD/EUR)
- **No conversion**: The system tracks amounts in their original currency (no automatic conversion)
- **Reporting**: Commission totals are grouped by currency
