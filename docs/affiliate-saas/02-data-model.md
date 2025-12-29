# 02 — Data Model (MVP)

All entities are scoped by `workspace_id` (multi-tenant boundary).

## Core tables

### workspaces
- `id`
- `name`
- `created_at`, `updated_at`

### users
- `id`
- `workspace_id` (if you prefer workspace-scoped users)
- `email`
- `role` (`merchant_owner|merchant_staff|affiliate`)
- auth fields...
- timestamps

> Alternative: global users + membership table. Pick whichever matches your existing app conventions.

### affiliates
Workspace-scoped influencer profile.
- `id`
- `workspace_id`
- `user_id` nullable (affiliate can have portal login)
- `display_name`
- `status` (`active|inactive`)
- timestamps

### affiliate_contracts
Commission configuration per affiliate (global for the workspace; not campaign-based).
- `id`
- `workspace_id`
- `affiliate_id`
- `status` (`active|inactive`)
- `commission_type` (`percent_net|fixed_per_order|fixed_per_item|tiered`)
- `config` JSON (typed based on commission_type)
- `starts_at`, `ends_at` nullable
- timestamps

Constraints:
- At most **one active** contract per `(workspace_id, affiliate_id)` at a time.

### campaigns (optional grouping)
Campaigns are organizational only (no commission overrides).
- `id`
- `workspace_id`
- `name`
- `status` (`active|inactive`)
- timestamps

### promo_codes
Promo codes are unique per workspace.
- `id`
- `workspace_id`
- `affiliate_id`
- `campaign_id` nullable
- `code` (string)
- `status` (`active|inactive`)
- timestamps

Constraints:
- Unique index: `(workspace_id, code)`

### orders
- `id`
- `workspace_id`
- `external_id` (merchant order id)
- `status` (`paid|refunded|partially_refunded|cancelled`)
- `needs_review` boolean
- `promo_code_text` nullable (as received; keep even if unknown)
- `attribution_status` (`attributed|unattributed`)
- `currency` (MKD|USD|EUR)
- Amount totals in minor units (integers):
  - `subtotal_amount`
  - `discount_amount`
  - `tax_amount`
  - `shipping_amount`
  - `total_amount`
- `occurred_at`
- timestamps

Constraints:
- Unique index: `(workspace_id, external_id)`
- All amounts stored in minor units (denars for MKD, cents for USD/EUR)
- Currency is required and immutable per order

### order_attributions
One attribution per order.
- `id`
- `order_id` (unique)
- `promo_code_id`
- `affiliate_id`
- `attribution_method` = `promo_code`
- `attributed_at`
- timestamps

Constraints:
- Unique index: `(order_id)` (enforces only one attribution per order)

### commission_entries (ledger)
Source of truth for "owed".
- `id`
- `workspace_id`
- `affiliate_id`
- `order_id` nullable
- `external_event_id` (idempotency key from integrations)
- `type` (`earning|adjustment`)
- `reason` (`order_paid|refund|manual_resolution`)
- `amount` (signed integer in minor units, negative allowed)
- `currency` (MKD|USD|EUR)
- `occurred_at`
- `rule_snapshot` JSON (contract used at the time)
- timestamps

Constraints:
- Unique index: `(workspace_id, external_event_id)`
- Amount stored in minor units (denars for MKD, cents for USD/EUR)
- Currency must match the associated order's currency

## Key computed values

### Owed (per affiliate, by currency)
```sql
SELECT currency, SUM(amount) as total_owed
FROM commission_entries
WHERE affiliate_id = ?
GROUP BY currency
```

**Note**: Totals are grouped by currency (no cross-currency summing)

### Attributed revenue (by currency)
```sql
SELECT currency, SUM(total_amount) as total_revenue
FROM orders
WHERE attribution_status = 'attributed' AND status = 'paid'
GROUP BY currency
```
