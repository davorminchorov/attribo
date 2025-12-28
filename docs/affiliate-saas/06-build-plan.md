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

## Milestone 3 — Integrations API *
- Workspace secret API keys (create/rotate/revoke) *
- Endpoints:
  - POST /api/integrations/orders
  - POST /api/integrations/orders/{external_id}/refunds
  - GET /api/integrations/promo-codes/{code}
- Idempotency via `event_id`

## Milestone 4 — Attribution + commission ledger
- Order attribution by promo code
- Commission calculation on net basis
- Ledger entry creation for:
  - order paid (earning)
  - refunds (proportional adjustment)

## Milestone 5 — Ops queues
- Unattributed orders queue + manual resolution flow (contract-based)
- Needs review queue + reason surfacing

## Milestone 6 — Reporting
- Merchant dashboards + exports
- Affiliate portal dashboards

## Suggested acceptance criteria
- Same integration event sent twice does not duplicate ledger entries.
- Unknown promo codes never break ingestion; orders are saved as unattributed.
- Totals mismatch sets needs_review but still processes attribution/commission.
- Refund creates negative adjustment and reduces owed correctly.
- Owed = sum(ledger) matches report totals.
