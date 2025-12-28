# 06 — Build Plan (MVP)

## Milestone 1 — Foundations ✓
- **Multi-tenant Infrastructure** ✓
  - Workspaces (multi-tenant boundary) ✓
  - `BelongsToWorkspace` trait/scope for automatic tenancy (Planned/In Progress)
  - Database-level unique constraints for `(workspace_id, code)` and `(workspace_id, external_id)` ✓
- **Identity & Access** ✓
  - Users + Roles (merchant_owner, merchant_staff, affiliate) ✓
  - Initial Policy-based authorization for workspace-scoped resources ✓
- **Core Entities** ✓
  - Affiliates (workspace-scoped profiles) ✓
  - Basic Campaigns support ✓

## Milestone 2 — Contracts + promo codes ✓
- **Affiliate Contracts** ✓
  - CRUD operations ✓
  - “One active contract per affiliate” validation logic ✓
- **Promo Codes** ✓
  - CRUD operations ✓
  - Global uniqueness within workspace ✓
- **Validation & Scoping** ✓
  - Form Requests with multi-tenant aware validation ✓

## Milestone 3 — Integrations API ✓
- **API Authentication** ✓
  - Workspace secret API keys (create/rotate/revoke) ✓
  - Implementation of `auth:sanctum` or simple header-based lookup for `WORKSPACE_SECRET_KEY` ✓
- **Endpoints Implementation** ✓
  - `POST /api/integrations/orders`: ✓
    - Upsert order by `(workspace_id, external_id)` ✓
    - Perform initial attribution attempt ✓
    - Idempotency check via `event_id` ✓
  - `POST /api/integrations/orders/{external_id}/refunds`: ✓
    - Update order status ✓
    - Create proportional negative adjustment entries ✓
  - `GET /api/integrations/promo-codes/{code}`: ✓
    - Quick validation for merchant systems ✓
- **Idempotency & Reliability** ✓
  - Global uniqueness constraint on `(workspace_id, external_event_id)` ✓
  - Handling of currency mismatch (only MKD allowed) ✓
  - Totals consistency validation (sets `needs_review=true`) ✓

## Milestone 4 — Attribution + commission ledger ✓
- **Attribution Logic** ✓
  - Exact match lookup on `(workspace_id, promo_code_text)` ✓
  - Creation of `order_attributions` records ✓
  - Tracking of `attribution_status` (attributed/unattributed) ✓
- **Commission Engine** ✓
  - Implementation of `percent_net` calculation (subtotal - discounts - tax - shipping) ✓
  - Implementation of `fixed_per_order` calculation ✓
  - Snapshotting contract configuration into `rule_snapshot` on ledger entries ✓
- **Ledger (Source of Truth)** ✓
  - Creation of `commission_entries` for every earning and adjustment ✓
  - Signed integer storage for `amount_denars` ✓
  - Computed "Owed" value via `SUM(amount_denars)` ✓

## Milestone 5 — Ops queues ✓
- **Unattributed Orders Queue** ✓
  - Manual resolution UI to link unattributed orders to affiliates/promo codes ✓
  - Triggering commission calculation upon manual resolution ✓
- **Needs Review Queue** ✓
  - Surfacing orders with totals mismatch or invalid refund ratios ✓
  - Automated "Needs Review" triggers for attributed orders without active contracts at the time of purchase ✓
- **Manual Adjustments** ✓
  - Stable idempotency keys for manual resolutions (`manual:resolve:{order_id}`) ✓

## Milestone 6 — Reporting
- **Merchant Dashboards**
  - Aggregate metrics by Affiliate and Promo Code
  - Revenue, Commission Owed, and Usage Count
  - CSV exports for payment processing
- **Affiliate Portal**
  - Simple dashboard showing "Total Owed" and "Active Codes"
  - Order-level earnings visibility (with masking if required)

## Suggested acceptance criteria
- Same integration event sent twice does not duplicate ledger entries.
- Unknown promo codes never break ingestion; orders are saved as unattributed.
- Totals mismatch sets needs_review but still processes attribution/commission.
- Refund creates negative adjustment and reduces owed correctly.
- Owed = sum(ledger) matches report totals.
