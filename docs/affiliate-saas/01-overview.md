# 01 — Overview

## Goal

Build a multi-tenant affiliate marketing SaaS where businesses track influencer performance and commissions via **promo codes**.

- Businesses (merchants) can:
  - Create campaigns (for grouping/organization)
  - Manage affiliates/influencers
  - Assign promo codes (unique per workspace)
  - Ingest orders via backend API
  - View reports: code usage, attributed revenue (MKD), commission owed
  - Resolve unattributed orders
- Affiliates can:
  - View their codes
  - View attributed orders and earnings (owed)
  - View commission ledger totals

## Actors & permissions

### Merchant (Business user)
- Owns workspace, manages affiliates, contracts, promo codes, campaigns
- Views dashboards and exports
- Resolves “unattributed” and “needs review” orders

### Affiliate / Influencer
- Has a workspace-scoped affiliate profile (and optionally a login user)
- Views reporting for their own attributed orders and ledger totals

### SaaS Admin (later)
- Manages plans, abuse monitoring, workspace suspension, etc.

## Core concept: ledger-based commissions

Instead of recalculating totals from scratch and mutating historical values, we store a **commission ledger**:

- Earnings entries: created when a paid order is attributed
- Adjustment entries: created for refunds/chargebacks (negative amounts)

“Owed” = sum of ledger entries.

## MVP feature set

### Merchant MVP
- Workspace + users
- Affiliates management
- Affiliate contracts (commission configuration per affiliate)
- Promo codes assignment
- Order ingestion API (paid + refunds)
- Dashboards: attributed revenue, commission owed, unattributed orders, needs-review queue
- CSV exports

### Affiliate MVP
- Dashboard: totals owed, timeline
- Orders list (no customer PII)
- Codes list
