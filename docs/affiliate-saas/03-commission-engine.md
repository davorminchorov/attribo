# 03 — Commission Engine

## Currency & precision
- **Multi-currency support**: MKD (Macedonian Denar), USD (US Dollar), EUR (Euro)
- All amounts stored as integers in **minor units**:
  - MKD: denars (1 denar = 100 deni, but stored as denars)
  - USD/EUR: cents (1 dollar/euro = 100 cents)
- No decimals in storage
- **No currency conversion**: Amounts are tracked in their original currency
- Commission currency always matches the order currency

## Net basis (locked)
Define net basis for commission as:

`net_amount = max(0, subtotal_amount - discount_amount - tax_amount - shipping_amount)`

All amounts in the calculation must be in the same currency.

## Contract types (MVP implementation)

### 1) percent_net
Config:
- `percent` (integer or float, e.g., 10 for 10% or 12.5 for 12.5%)

Calculation:
- `commission_amount = round(net_amount * percent / 100)`
- Currency: inherited from order currency

Rounding:
- Use standard rounding and keep it consistent system-wide.

**Multi-currency behavior**:
- Percentage rates are currency-agnostic (10% works for any currency)
- Commission calculated in the same currency as the order

### 2) fixed_per_order
Config:
- `fixed_amount` (integer in minor units)
- `currency` (MKD|USD|EUR)

Calculation:
- `commission_amount = fixed_amount`
- Commission currency must match order currency
- If currencies don't match, flag order for review

**Example configs**:
```json
{"fixed_amount": 500, "currency": "MKD"}  // 500 denars
{"fixed_amount": 1000, "currency": "USD"} // $10.00 (1000 cents)
```

> Schema can include other types (`fixed_per_item`, `tiered`) but only the above two are required for MVP.

## Order totals consistency check (Needs review)

Expected total:
`expected_total = subtotal_amount - discount_amount + tax_amount + shipping_amount`

If `expected_total !== total_amount`:
- Accept the order event
- Set `orders.needs_review = true`

**Multi-currency validation**:
- All five amounts (subtotal, discount, tax, shipping, total) must be in the same currency
- Mixed currencies within an order are rejected (validation error)

## Ledger behavior

### On paid order (earning entry)
If order is attributed and event is new (idempotency):
- Create `commission_entries`:
  - `type = earning`
  - `reason = order_paid`
  - `amount = +commission_amount` (in minor units)
  - `currency = order.currency`
  - `rule_snapshot = { contract_type, config, effective_dates, ... }`

### Refunds: proportional negative adjustments

Refund input:
- `refund_amount` (integer in minor units)
- `currency` (must match order currency)

Proportional approach:
1. Validate refund currency matches order currency (reject if mismatch)
2. Determine original commission for the order (read the earning entry)
3. Compute ratio:
   - if `total_amount <= 0`, ratio is invalid → mark needs_review and treat ratio as 0
   - else `ratio = clamp(refund_amount / total_amount, 0..1)`
4. Adjustment:
   - `adjustment_amount = -round(original_commission_amount * ratio)`
5. Create `commission_entries`:
   - `type = adjustment`
   - `reason = refund`
   - `amount = adjustment_amount` (negative)
   - `currency = order.currency`

Order status update:
- if `refund_amount >= total_amount` → `refunded`
- else → `partially_refunded`

**Multi-currency behavior**:
- Refund currency must match original order currency
- Cross-currency refunds are rejected
- Adjustment always in the same currency as the original commission

## Manual resolution of unattributed orders
When merchant resolves attribution:
- Create `order_attributions`
- Create earning entry computed from contract at `orders.occurred_at`
- Use a stable `external_event_id` like `manual:resolve:{order_id}` to ensure idempotency
- No manual override of amount (locked)
