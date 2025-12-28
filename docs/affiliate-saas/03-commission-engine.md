# 03 — Commission Engine

## Currency & precision
- All amounts are integer **denars** (MKD).
- No decimals.

## Net basis (locked)
Define net basis for commission as:

`net_denars = max(0, subtotal_denars - discount_denars - tax_denars - shipping_denars)`

## Contract types (MVP implementation)

### 1) percent_net
Config:
- `percent` (integer or decimal-like integer basis; simplest: integer percent, e.g. 10)

Calculation:
- `commission_denars = round(net_denars * percent / 100)`

Rounding:
- Use standard rounding and keep it consistent system-wide.

### 2) fixed_per_order
Config:
- `fixed_denars` (integer)

Calculation:
- `commission_denars = fixed_denars`

> Schema can include other types (`fixed_per_item`, `tiered`) but only the above two are required for MVP.

## Order totals consistency check (Needs review)

Expected total:
`expected_total = subtotal_denars - discount_denars + tax_denars + shipping_denars`

If `expected_total !== total_denars`:
- Accept the order event
- Set `orders.needs_review = true`

## Ledger behavior

### On paid order (earning entry)
If order is attributed and event is new (idempotency):
- Create `commission_entries`:
  - `type = earning`
  - `reason = order_paid`
  - `amount_denars = +commission_denars`
  - `rule_snapshot = { contract_type, config, effective_dates, ... }`

### Refunds: proportional negative adjustments

Refund input: `refunded_denars` (integer)

Proportional approach:
1. Determine original commission for the order (prefer reading the earning entry).
2. Compute ratio:
   - if `total_denars <= 0`, ratio is invalid → mark needs_review and treat ratio as 0
   - else `ratio = clamp(refunded_denars / total_denars, 0..1)`
3. Adjustment:
   - `adjustment_denars = -round(original_commission_denars * ratio)`
4. Create `commission_entries`:
   - `type = adjustment`
   - `reason = refund`
   - `amount_denars = adjustment_denars`

Order status update:
- if `refunded_denars >= total_denars` → `refunded`
- else → `partially_refunded`

## Manual resolution of unattributed orders
When merchant resolves attribution:
- Create `order_attributions`
- Create earning entry computed from contract at `orders.occurred_at`
- Use a stable `external_event_id` like `manual:resolve:{order_id}` to ensure idempotency
- No manual override of amount (locked)
