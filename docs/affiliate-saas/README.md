# Affiliate Promo-Code SaaS (MVP Plan)

This folder contains the agreed MVP plan/spec for an affiliate marketing SaaS focused on **promo-code attribution** (no link/click tracking yet).

## Decisions (locked)

- Currency: **MKD only**, stored as **integer denars only** (no decimals).
- Promo codes: **unique globally per workspace**.
- Attribution: **one promo code per order max**.
- Unknown promo code: store order as **unattributed**.
- Commissions: per affiliate **contract** (global for that affiliate in the workspace; not campaign-based).
- Integration: **backend-only** server-to-server; totals are trusted.
- Totals validation: accept events but mark order **Needs review** if totals are inconsistent.
- Refund handling: **proportional** refunds; represented as **negative ledger entries**.
- Manual resolution: merchant can resolve unattributed orders, but commission uses **contract calculation only** (no manual override).
- Percent commissions use **net basis**.

## Contents

- [01-overview.md](./01-overview.md) — product scope, actors, MVP features
- [02-data-model.md](./02-data-model.md) — tables/entities, constraints, “owed” definition
- [03-commission-engine.md](./03-commission-engine.md) — net basis, calculation rules, refund proportional logic
- [04-integration-api.md](./04-integration-api.md) — endpoints, payloads, idempotency, responses
- [05-merchant-affiliate-ux.md](./05-merchant-affiliate-ux.md) — key screens + operational queues (unattributed/needs review)
- [06-build-plan.md](./06-build-plan.md) — implementation sequence and milestones

## Non-goals (MVP)

- No payout sending (only tracking what’s owed).
- No client-side “widgets” that submit money totals.
- No multi-currency.
- No multi-touch attribution / click tracking.
