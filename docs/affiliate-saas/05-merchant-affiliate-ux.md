# 05 — Merchant & Affiliate UX (MVP)

## Merchant screens

### Affiliates
- List affiliates (active/inactive)
- Create/edit affiliate profile
- Create/edit affiliate contract:
  - percent_net (percent)
  - fixed_per_order (fixed_denars)
- Show current contract status and effective dates

### Promo Codes
- Create promo code
- Assign to affiliate (+ optional campaign)
- Enforce uniqueness per workspace
- Activate/deactivate code

### Orders
- Orders list with filters:
  - Attributed / Unattributed
  - Needs review
  - Status (paid/refunded/partially_refunded)
- Order detail:
  - Totals, promo_code_text, attribution status
  - Attribution details (affiliate, code)
  - Commission ledger entries for that order (earning + adjustments)

### Unattributed queue
- Show orders where `attribution_status=unattributed`
- Action: Resolve attribution (select promo code or affiliate)
  - Creates attribution and earning ledger entry (contract-based)

### Needs review queue
- Show orders where `needs_review=true`
- Display reasons (suggested):
  - totals mismatch (expected vs provided)
  - refund ratio invalid (total=0)
  - attributed but no active contract at order time
  - duplicate/strange events detected
- Actions:
  - mark resolved
  - reprocess commission (optional internal action)

### Reports
- By affiliate:
  - attributed orders count
  - attributed revenue (MKD)
  - commission owed (ledger sum)
- By promo code:
  - usage count (attributed orders)
  - revenue + owed
- Export CSV

## Affiliate screens

### Dashboard
- Total owed (all time)
- Owed this month (optional)
- Simple timeline chart (optional)

### Orders / Earnings
- List of attributed orders:
  - date, external order id (or masked), totals, commission amount, status
- Ledger entries view (optional):
  - show earnings and adjustments separately

### Codes
- List active promo codes assigned to the affiliate
- Copy-to-clipboard functionality in UI
