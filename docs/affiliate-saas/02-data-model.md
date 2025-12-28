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
- Denars totals (integers):
  - `subtotal_denars`
  - `discount_denars`
  - `tax_denars`
  - `shipping_denars`
  - `total_denars`
- `occurred_at`
- timestamps

Constraints:
- Unique index: `(workspace_id, external_id)`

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
Source of truth for “owed”.
- `id`
- `workspace_id`
- `affiliate_id`
- `order_id` nullable
- `external_event_id` (idempotency key from integrations)
- `type` (`earning|adjustment`)
- `reason` (`order_paid|refund|manual_resolution`)
- `amount_denars` (signed integer, negative allowed)
- `occurred_at`
- `rule_snapshot` JSON (contract used at the time)
- timestamps

Constraints:
- Unique index: `(workspace_id, external_event_id)`

## Key computed values

### Owed (per affiliate)
`owed_denars = SUM(commission_entries.amount_denars)`

### Attributed revenue
Depends on reporting definition, but typically:
- sum of `orders.total_denars` where `attribution_status=attributed` and `status=paid`
