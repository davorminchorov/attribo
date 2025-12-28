# 07 — Vertical Slices

## Overview

This document defines vertical slices for the affiliate marketing SaaS. Each slice represents a complete end-to-end feature that delivers value to users and can be implemented, tested, and deployed independently.

## Vertical Slice Principles

- **End-to-end functionality**: Each slice includes backend, API, database, and UI components
- **User value**: Each slice delivers a complete, testable user capability
- **Thin but complete**: Slices are narrow in scope but deep in implementation
- **Independently deployable**: Slices can be released without depending on other slices
- **Cross-layer**: Slices cut through all architectural layers (UI → API → Business Logic → Data)

---

## Slice 1: Workspace & Affiliate Creation

**User Story**: As a merchant, I want to create my workspace and add my first affiliate so I can start tracking their performance.

### Components
- **Backend**:
  - Workspace creation logic
  - User authentication/registration
  - Affiliate CRUD operations
  - Multi-tenant scoping with `BelongsToWorkspace` trait
- **API**:
  - `POST /api/workspaces` (or part of registration)
  - `POST /api/affiliates`
  - `GET /api/affiliates`
  - `GET /api/affiliates/{id}`
  - `PUT /api/affiliates/{id}`
- **Database**:
  - `workspaces` table
  - `users` table
  - `affiliates` table
- **UI**:
  - Workspace creation/registration flow
  - Affiliates list page
  - Create/edit affiliate form

### Acceptance Criteria
- Merchant can register and create workspace
- Merchant can add affiliate with display name
- Affiliate appears in list
- Workspace isolation is enforced (can't see other workspaces' affiliates)

---

## Slice 2: Affiliate Contracts & Commission Configuration

**User Story**: As a merchant, I want to create commission contracts for affiliates so they know how much they'll earn.

### Components
- **Backend**:
  - Affiliate contract CRUD operations
  - Contract validation (one active contract per affiliate)
  - Commission type logic (`percent_net`, `fixed_per_order`)
- **API**:
  - `POST /api/affiliates/{id}/contracts`
  - `GET /api/affiliates/{id}/contracts`
  - `PUT /api/contracts/{id}`
  - `DELETE /api/contracts/{id}`
- **Database**:
  - `affiliate_contracts` table
  - Unique constraint on active contracts per affiliate
- **UI**:
  - Contract creation form (select commission type, configure parameters)
  - Contract list/history view
  - Contract status display (active/inactive)
  - Contract effective dates management

### Acceptance Criteria
- Merchant can create percent_net contract (e.g., 10% of net)
- Merchant can create fixed_per_order contract (e.g., 500 denars per order)
- System prevents multiple active contracts for same affiliate
- Contract configuration is validated based on type

---

## Slice 3: Promo Code Management

**User Story**: As a merchant, I want to create and assign promo codes to affiliates so customers can use them during checkout.

### Components
- **Backend**:
  - Promo code CRUD operations
  - Global uniqueness validation per workspace
  - Promo code activation/deactivation
  - Optional campaign assignment
- **API**:
  - `POST /api/promo-codes`
  - `GET /api/promo-codes`
  - `PUT /api/promo-codes/{id}`
  - `DELETE /api/promo-codes/{id}`
- **Database**:
  - `promo_codes` table
  - `campaigns` table (optional grouping)
  - Unique index: `(workspace_id, code)`
- **UI**:
  - Promo codes list page
  - Create promo code form (code, affiliate, campaign)
  - Activate/deactivate toggle
  - Visual indication of active/inactive status

### Acceptance Criteria
- Merchant can create promo code for affiliate
- System prevents duplicate codes within workspace
- Merchant can activate/deactivate codes
- Merchant can optionally assign code to campaign

---

## Slice 4: Integration API — Paid Orders

**User Story**: As a merchant's backend system, I want to submit paid orders to the SaaS so affiliates get credited automatically.

### Components
- **Backend**:
  - API authentication via workspace secret key
  - Order ingestion logic
  - Automatic attribution based on promo code
  - Idempotency handling via `event_id`
  - Commission calculation engine
  - Ledger entry creation
- **API**:
  - API key generation/management endpoints
  - `POST /api/integrations/orders`
- **Database**:
  - `orders` table
  - `order_attributions` table
  - `commission_entries` table (ledger)
  - Unique constraint: `(workspace_id, external_event_id)`
- **UI**:
  - API key management page (generate, view, revoke)
  - Integration documentation page

### Acceptance Criteria
- Merchant can generate workspace API key
- Backend can submit paid order with promo code
- System attributes order to correct affiliate/code
- System calculates commission based on active contract
- System creates earning ledger entry
- Duplicate `event_id` doesn't create duplicate entries
- Unknown promo code saves order as unattributed
- Totals mismatch sets `needs_review=true` but processes anyway

---

## Slice 5: Order Attribution & Commission Ledger

**User Story**: As the system, I want to automatically attribute orders and calculate commissions so affiliates see accurate earnings.

### Components
- **Backend**:
  - Attribution lookup logic: `(workspace_id, promo_code_text)`
  - Net basis calculation: `max(0, subtotal - discount - tax - shipping)`
  - Commission calculation for both contract types
  - Rule snapshot storage
  - Totals consistency validation
- **Business Logic**:
  - `percent_net`: `commission = round(net * percent / 100)`
  - `fixed_per_order`: `commission = fixed_denars`
- **Database**:
  - `order_attributions` record creation
  - `commission_entries` earning record
  - `rule_snapshot` JSON storage

### Acceptance Criteria
- Order with valid promo code creates attribution record
- Commission calculated using net basis for percent_net
- Commission uses fixed amount for fixed_per_order
- Contract configuration snapshotted in ledger entry
- Totals inconsistency detected and flagged
- Commission still calculated even if needs_review=true

---

## Slice 6: Refunds & Adjustments

**User Story**: As a merchant's backend system, I want to submit refunds so affiliate commissions are adjusted proportionally.

### Components
- **Backend**:
  - Refund processing logic
  - Proportional adjustment calculation
  - Negative ledger entry creation
  - Order status updates
- **API**:
  - `POST /api/integrations/orders/{external_id}/refunds`
- **Business Logic**:
  - Ratio calculation: `ratio = clamp(refunded_denars / total_denars, 0..1)`
  - Adjustment: `adjustment_denars = -round(original_commission * ratio)`
  - Status update: `refunded` or `partially_refunded`

### Acceptance Criteria
- Full refund creates negative adjustment equal to original commission
- Partial refund creates proportional negative adjustment
- Order status updates to `refunded` or `partially_refunded`
- Refund with `total_denars=0` sets `needs_review=true`
- Adjustment idempotency via `event_id`

---

## Slice 7: Merchant Orders Dashboard

**User Story**: As a merchant, I want to view all orders with their attribution status so I can see what's been attributed to affiliates.

### Components
- **Backend**:
  - Orders list query with filters
  - Attribution status aggregation
  - Order details retrieval
- **API**:
  - `GET /api/orders` (with filters: attributed/unattributed, needs_review, status)
  - `GET /api/orders/{id}`
- **UI**:
  - Orders list page with filters
  - Order detail page showing:
    - Totals breakdown
    - Promo code text
    - Attribution status
    - Linked affiliate (if attributed)
    - Commission ledger entries for that order

### Acceptance Criteria
- Merchant sees all orders in workspace
- Can filter by attribution status
- Can filter by needs_review flag
- Can filter by order status (paid/refunded/etc)
- Order detail shows complete attribution and commission info

---

## Slice 8: Unattributed Orders Queue

**User Story**: As a merchant, I want to manually resolve unattributed orders so affiliates get credited for orders that didn't have a promo code.

### Components
- **Backend**:
  - Unattributed orders query
  - Manual resolution logic
  - Attribution creation
  - Commission calculation at order time
  - Ledger entry with stable idempotency key
- **API**:
  - `GET /api/orders/unattributed`
  - `POST /api/orders/{id}/resolve-attribution`
- **UI**:
  - Unattributed orders queue page
  - Resolution modal/form (select affiliate or promo code)
  - Confirmation and result display

### Acceptance Criteria
- Merchant sees all unattributed orders
- Merchant can select affiliate/promo code to attribute
- System creates attribution record
- System calculates commission using contract at `orders.occurred_at`
- Uses stable idempotency key: `manual:resolve:{order_id}`
- Order moves out of unattributed queue

---

## Slice 9: Needs Review Queue

**User Story**: As a merchant, I want to see orders that need review so I can investigate and resolve data issues.

### Components
- **Backend**:
  - Needs review orders query
  - Review reasons detection
  - Mark as resolved action
- **API**:
  - `GET /api/orders/needs-review`
  - `POST /api/orders/{id}/mark-reviewed`
- **UI**:
  - Needs review queue page
  - Display review reasons:
    - Totals mismatch (expected vs provided)
    - Invalid refund ratio (total=0)
    - Attributed but no active contract at order time
  - Mark as reviewed action

### Acceptance Criteria
- Merchant sees all orders with `needs_review=true`
- Reasons are clearly displayed
- Merchant can mark order as reviewed
- `needs_review` flag is cleared

---

## Slice 10: Merchant Reporting — By Affiliate

**User Story**: As a merchant, I want to see performance reports by affiliate so I know how much revenue each affiliate generated and how much commission I owe.

### Components
- **Backend**:
  - Aggregate queries by affiliate
  - Attributed orders count
  - Attributed revenue sum
  - Commission owed (ledger sum)
  - CSV export generation
- **API**:
  - `GET /api/reports/by-affiliate`
  - `GET /api/reports/by-affiliate/export.csv`
- **UI**:
  - Report page with table showing:
    - Affiliate name
    - Orders count
    - Attributed revenue (MKD)
    - Commission owed (MKD)
  - CSV export button

### Acceptance Criteria
- Report shows all affiliates with at least one attributed order
- Revenue = sum of `orders.total_denars` where attributed and paid
- Owed = sum of `commission_entries.amount_denars` for that affiliate
- CSV export includes all data
- Numbers match ledger exactly

---

## Slice 11: Merchant Reporting — By Promo Code

**User Story**: As a merchant, I want to see performance reports by promo code so I can identify which codes are driving the most sales.

### Components
- **Backend**:
  - Aggregate queries by promo code
  - Usage count (attributed orders)
  - Revenue and commission by code
  - CSV export
- **API**:
  - `GET /api/reports/by-promo-code`
  - `GET /api/reports/by-promo-code/export.csv`
- **UI**:
  - Report page with table showing:
    - Promo code
    - Affiliate name
    - Usage count
    - Attributed revenue (MKD)
    - Commission owed (MKD)
  - CSV export button

### Acceptance Criteria
- Report shows all promo codes with at least one attributed order
- Usage count = number of attributed orders
- Revenue and commission aggregated correctly
- CSV export available
- Can sort by revenue or usage

---

## Slice 12: Affiliate Portal — Dashboard

**User Story**: As an affiliate, I want to see my total earnings so I know how much commission I've earned.

### Components
- **Backend**:
  - Affiliate-scoped queries (filter by `affiliate_id`)
  - Total owed calculation (ledger sum)
  - Current month owed (optional)
- **API**:
  - `GET /api/affiliate/dashboard`
- **UI**:
  - Affiliate dashboard showing:
    - Total owed (all time)
    - Owed this month (optional)
    - Active promo codes count
  - Simple timeline chart (optional)

### Acceptance Criteria
- Affiliate sees only their own data
- Total owed = sum of their commission entries
- Dashboard loads quickly
- Mobile responsive

---

## Slice 13: Affiliate Portal — Orders & Earnings

**User Story**: As an affiliate, I want to see my attributed orders and earnings details so I can verify my commissions.

### Components
- **Backend**:
  - Affiliate-scoped orders query
  - Ledger entries query
- **API**:
  - `GET /api/affiliate/orders`
  - `GET /api/affiliate/ledger`
- **UI**:
  - Orders list showing:
    - Date
    - External order ID (or masked)
    - Order total
    - Commission amount
    - Status
  - Ledger entries view (optional):
    - Earnings vs adjustments
    - Running total

### Acceptance Criteria
- Affiliate sees only attributed orders for their affiliate_id
- No customer PII exposed
- Commission amounts visible
- Refund adjustments shown as negative amounts

---

## Slice 14: Affiliate Portal — My Promo Codes

**User Story**: As an affiliate, I want to see my assigned promo codes so I can share them with my audience.

### Components
- **Backend**:
  - Affiliate-scoped promo codes query
- **API**:
  - `GET /api/affiliate/promo-codes`
- **UI**:
  - Promo codes list showing:
    - Code text
    - Campaign (if assigned)
    - Status (active/inactive)
  - Copy-to-clipboard button for each code

### Acceptance Criteria
- Affiliate sees only codes assigned to them
- Only active codes shown (or inactive marked clearly)
- One-click copy functionality works
- Mobile responsive

---

## Slice 15: Integration API — Promo Code Validation

**User Story**: As a merchant's backend system, I want to validate promo codes in real-time so I can show customers if their code is valid.

### Components
- **Backend**:
  - Promo code lookup by code text
  - Status check (active/inactive)
- **API**:
  - `GET /api/integrations/promo-codes/{code}`

### Acceptance Criteria
- Endpoint returns validation result
- Shows active/inactive status
- Returns affiliate_id if valid
- Fast response time (<100ms)
- Works with workspace API key authentication

---

## Implementation Sequence Recommendation

### Phase 1: Foundation (Slices 1-3)
Build the core merchant workflow for setting up affiliates and codes:
1. Slice 1: Workspace & Affiliate Creation
2. Slice 2: Affiliate Contracts & Commission Configuration
3. Slice 3: Promo Code Management

### Phase 2: Integration & Attribution (Slices 4-6)
Enable backend order ingestion and commission calculation:
4. Slice 4: Integration API — Paid Orders
5. Slice 5: Order Attribution & Commission Ledger
6. Slice 6: Refunds & Adjustments

### Phase 3: Merchant Operations (Slices 7-9)
Add operational queues and order management:
7. Slice 7: Merchant Orders Dashboard
8. Slice 8: Unattributed Orders Queue
9. Slice 9: Needs Review Queue

### Phase 4: Merchant Reporting (Slices 10-11)
Add reporting and analytics:
10. Slice 10: Merchant Reporting — By Affiliate
11. Slice 11: Merchant Reporting — By Promo Code

### Phase 5: Affiliate Portal (Slices 12-14)
Build affiliate self-service views:
12. Slice 12: Affiliate Portal — Dashboard
13. Slice 13: Affiliate Portal — Orders & Earnings
14. Slice 14: Affiliate Portal — My Promo Codes

### Phase 6: Enhanced Integration (Slice 15)
Add real-time validation:
15. Slice 15: Integration API — Promo Code Validation

---

## Testing Strategy Per Slice

Each vertical slice should include:

### Unit Tests
- Business logic calculations (commission, refunds, net basis)
- Validation rules (uniqueness, contract activation)
- Edge cases (zero totals, negative amounts)

### Integration Tests
- Full API request/response cycle
- Database constraints and transactions
- Multi-tenant isolation

### Feature Tests
- End-to-end user flows
- UI interactions
- Error handling

### Acceptance Tests
- All acceptance criteria from slice definition
- Idempotency verification
- Cross-slice integration points

---

## Benefits of Vertical Slicing

1. **Faster feedback**: Each slice can be demoed to stakeholders
2. **Reduced risk**: Incremental delivery means less integration risk
3. **Better testing**: Each slice is testable in isolation
4. **Clearer progress**: Completed slices = working features
5. **Easier prioritization**: Slices can be reordered based on business value
6. **Team parallelization**: Different slices can be worked on concurrently
