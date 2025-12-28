# 06 — Build Plan (MVP)

## Milestone 1 — Foundations ✓
- Workspaces (tenancy scoping) ✓
- Users + roles (merchant_owner / merchant_staff / affiliate) ✓
- Affiliates (workspace-scoped profiles) ✓

## Milestone 2 — Contracts + promo codes ✓
- Affiliate contracts CRUD ✓
- Promo codes CRUD ✓
- Enforce `(workspace_id, code)` uniqueness ✓
- “One active contract per affiliate” constraint + validation ✓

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
