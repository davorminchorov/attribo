<?php

namespace Integration;

use App\Models\Workspace;
use Attribution\AttributionMethod;
use Attribution\Events\OrderAttributed;
use Attribution\OrderAttribution;
use Attribution\PromoCode;
use Commission\CommissionEntry;
use Commission\Events\CommissionRecorded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Integration\Events\OrderIngested;
use Integration\Events\OrderMarkedForReview;
use Integration\Events\OrderRefunded;
use Integration\Factories\OrderFactory;
use MerchantPortal\ContractConfiguration\AffiliateContract;

final class Order extends Model
{
    /** @use HasFactory<\Integration\Factories\OrderFactory> */
    use HasFactory;

    /**
     * @var array<int, object>
     */
    private array $recordedEvents = [];

    protected static function newFactory()
    {
        return OrderFactory::new();
    }

    protected $fillable = [
        'workspace_id',
        'external_id',
        'external_event_id',
        'status',
        'needs_review',
        'promo_code_text',
        'attribution_status',
        'currency',
        'subtotal_amount',
        'discount_amount',
        'tax_amount',
        'shipping_amount',
        'total_amount',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'needs_review' => 'boolean',
            'currency' => \App\Shared\Currency::class,
            'occurred_at' => 'datetime',
        ];
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function attribution(): HasOne
    {
        return $this->hasOne(OrderAttribution::class);
    }

    public function commissionEntries(): HasMany
    {
        return $this->hasMany(CommissionEntry::class);
    }

    /**
     * Get order totals as a value object.
     *
     * @return OrderTotals The order's totals including subtotal, discount, tax, shipping, and total
     */
    public function getTotals(): OrderTotals
    {
        return OrderTotals::fromRaw(
            $this->subtotal_amount,
            $this->discount_amount,
            $this->tax_amount,
            $this->shipping_amount,
            $this->total_amount,
            $this->currency
        );
    }

    /**
     * Check if this order can be attributed to an affiliate.
     *
     * An order can be attributed if it is currently unattributed and has a promo code.
     *
     * @return bool True if the order can be attributed, false otherwise
     */
    public function canBeAttributed(): bool
    {
        return $this->attribution_status === AttributionStatus::Unattributed->value
            && $this->promo_code_text !== null;
    }

    /**
     * Mark this order as needing manual review.
     *
     * This is typically used when there are discrepancies or issues that require
     * merchant intervention (e.g., totals mismatch, missing contract).
     *
     * @param  string  $reason  The reason this order needs review (e.g., 'no_contract', 'zero_total')
     */
    public function markAsNeedsReview(string $reason = 'unknown'): void
    {
        $this->needs_review = true;
        $this->save();

        $this->recordEvent(new OrderMarkedForReview(
            orderId: $this->id,
            reason: $reason,
            occurredAt: new \DateTimeImmutable
        ));
    }

    /**
     * Process a refund for this order and update its status.
     *
     * The order status will be set to:
     * - Refunded: if the refund amount equals or exceeds the order total
     * - PartiallyRefunded: if the refund amount is less than the order total
     *
     * @param  Money  $refundAmount  The amount being refunded
     */
    public function refund(Money $refundAmount): void
    {
        $total = Money::fromMinorUnits($this->total_amount, $this->currency);

        $this->status = $refundAmount->isGreaterThan($total) || $refundAmount->equals($total)
            ? OrderStatus::Refunded->value
            : OrderStatus::PartiallyRefunded->value;

        $this->save();

        $this->recordEvent(new OrderRefunded(
            orderId: $this->id,
            refundAmount: $refundAmount,
            newStatus: $this->status,
            occurredAt: new \DateTimeImmutable
        ));
    }

    /**
     * Attribute this order to an affiliate using a promo code.
     *
     * @param  PromoCode  $promoCode  The promo code to attribute the order with
     * @param  AttributionMethod  $method  The attribution method used
     * @return OrderAttribution|null The created attribution, or null if order cannot be attributed
     */
    public function attributeToAffiliate(PromoCode $promoCode, AttributionMethod $method): ?OrderAttribution
    {
        // Business rule: Can only attribute unattributed orders with promo code
        if (! $this->canBeAttributed()) {
            return null;
        }

        // Create attribution
        $attribution = OrderAttribution::create([
            'order_id' => $this->id,
            'promo_code_id' => $promoCode->id,
            'affiliate_id' => $promoCode->affiliate_id,
            'attribution_method' => $method->value,
            'attributed_at' => new \DateTimeImmutable,
        ]);

        // Update order state
        $this->attribution_status = AttributionStatus::Attributed->value;
        $this->save();

        // Record event
        $this->recordEvent(new OrderAttributed(
            orderId: $this->id,
            attributionId: $attribution->id,
            affiliateId: $attribution->affiliate_id,
            attributionMethod: $method->value,
            occurredAt: new \DateTimeImmutable
        ));

        return $attribution;
    }

    /**
     * Manually attribute (or re-attribute) this order to an affiliate.
     *
     * @param  int  $affiliateId  The affiliate to attribute the order to
     * @param  int|null  $promoCodeId  The promo code ID to associate (optional)
     * @param  AttributionMethod  $method  The attribution method used
     * @return OrderAttribution The created attribution
     */
    public function manuallyAttributeToAffiliate(
        int $affiliateId,
        ?int $promoCodeId,
        AttributionMethod $method
    ): OrderAttribution {
        // Remove existing attribution if any
        $this->attribution()->delete();

        // Create new attribution
        $attribution = OrderAttribution::create([
            'order_id' => $this->id,
            'promo_code_id' => $promoCodeId,
            'affiliate_id' => $affiliateId,
            'attribution_method' => $method->value,
            'attributed_at' => new \DateTimeImmutable,
        ]);

        // Update order state
        $this->attribution_status = AttributionStatus::Attributed->value;
        $this->save();

        // Record event
        $this->recordEvent(new OrderAttributed(
            orderId: $this->id,
            attributionId: $attribution->id,
            affiliateId: $attribution->affiliate_id,
            attributionMethod: $method->value,
            occurredAt: new \DateTimeImmutable
        ));

        return $attribution;
    }

    /**
     * Ingest order data from external system.
     *
     * This is used for both creating new orders and updating existing ones.
     * Records OrderIngested event if order can be attributed.
     *
     * @param  OrderTotals  $totals  The order totals (subtotal, discount, tax, shipping, total)
     * @param  string  $externalEventId  The external event ID for idempotency
     * @param  OrderStatus  $status  The order status
     * @param  string|null  $promoCode  The promo code text (if any)
     * @param  \DateTimeInterface|null  $occurredAt  When the order occurred (required for new orders)
     */
    public function ingest(
        OrderTotals $totals,
        string $externalEventId,
        OrderStatus $status,
        ?string $promoCode,
        ?\DateTimeInterface $occurredAt = null
    ): void {
        // Business rule: Set occurred_at for new orders only
        if (! $this->exists && $occurredAt) {
            $this->occurred_at = $occurredAt;
        }

        // Update order data
        $this->external_event_id = $externalEventId;
        $this->status = $status->value;
        $this->promo_code_text = $promoCode;
        $this->currency = $totals->currency();
        $this->subtotal_amount = $totals->subtotal->toMinorUnits();
        $this->discount_amount = $totals->discount->toMinorUnits();
        $this->tax_amount = $totals->tax->toMinorUnits();
        $this->shipping_amount = $totals->shipping->toMinorUnits();
        $this->total_amount = $totals->total->toMinorUnits();
        $this->needs_review = $totals->needsReview();

        // Set default attribution status for new orders
        if ($this->attribution_status === null) {
            $this->attribution_status = AttributionStatus::Unattributed->value;
        }

        $this->save();

        // Record event only if order can be attributed
        if ($this->canBeAttributed()) {
            $this->recordEvent(new OrderIngested(
                orderId: $this->id,
                externalId: $this->external_id,
                promoCode: $this->promo_code_text,
                total: Money::fromMinorUnits($this->total_amount, $this->currency),
                occurredAt: new \DateTimeImmutable
            ));
        }
    }

    /**
     * Record commission for this order using the given contract.
     *
     * @param  AffiliateContract|null  $contract  The affiliate contract to use for calculating commission
     * @param  OrderAttribution  $attribution  The attribution record
     * @param  string  $externalEventId  The external event ID for idempotency
     * @return CommissionEntry|null Commission entry, or null if order needs review
     */
    public function recordCommission(
        ?AffiliateContract $contract,
        OrderAttribution $attribution,
        string $externalEventId
    ): ?CommissionEntry {
        // Business rule: Cannot record commission without a contract
        if (! $contract) {
            $this->markAsNeedsReview('no_contract');

            return null;
        }

        // Business rule: Contract must be active for this order's date
        if (! $contract->isActiveAt($this->occurred_at)) {
            $this->markAsNeedsReview('no_contract');

            return null;
        }

        // Calculate commission using contract
        $commission = $contract->calculateCommission($this->getTotals());
        $amountMinorUnits = $commission->toMinorUnits();
        $currency = $commission->currency();

        // Create commission entry
        $commissionEntry = CommissionEntry::create([
            'workspace_id' => $this->workspace_id,
            'affiliate_id' => $attribution->affiliate_id,
            'order_id' => $this->id,
            'external_event_id' => $externalEventId,
            'type' => 'earning',
            'reason' => 'order_paid',
            'amount' => $amountMinorUnits,
            'currency' => $currency->value,
            'occurred_at' => $this->occurred_at,
            'rule_snapshot' => [
                'contract_id' => $contract->id,
                'commission_type' => $contract->commission_type,
                'config' => $contract->config,
                'starts_at' => $contract->starts_at?->toIso8601String(),
                'ends_at' => $contract->ends_at?->toIso8601String(),
            ],
        ]);

        // Record event
        $this->recordEvent(new CommissionRecorded(
            orderId: $this->id,
            commissionId: $commissionEntry->id,
            affiliateId: $commissionEntry->affiliate_id,
            amountMinorUnits: $commissionEntry->amount,
            currency: $commissionEntry->currency,
            occurredAt: new \DateTimeImmutable
        ));

        return $commissionEntry;
    }

    /**
     * Record a refund adjustment for this order.
     *
     * This method validates that the order total is valid for processing a refund adjustment.
     * If the total is zero or negative, the order is marked for review and no adjustment is created.
     *
     * @param  CommissionEntry  $originalEarning  The original earning commission entry
     * @param  int  $refundedAmount  The amount refunded in minor units
     * @param  string  $externalEventId  The external event ID for idempotency
     * @return CommissionEntry|null The created adjustment entry, or null if order needs review
     */
    public function recordRefundAdjustment(
        CommissionEntry $originalEarning,
        int $refundedAmount,
        string $externalEventId
    ): ?CommissionEntry {
        // Business rule: Cannot process refund adjustments for orders with zero or negative totals
        if ($this->total_amount <= 0) {
            $this->markAsNeedsReview('zero_total');

            return null;
        }

        // Delegate to commission entry to create the adjustment
        return $originalEarning->createRefundAdjustment(
            refundedAmount: $refundedAmount,
            orderTotalAmount: $this->total_amount,
            currency: $this->currency,
            externalEventId: $externalEventId
        );
    }

    /**
     * Record a domain event for later dispatching.
     *
     * @param  object  $event  The event to record
     */
    private function recordEvent(object $event): void
    {
        $this->recordedEvents[] = $event;
    }

    /**
     * Release and clear all recorded events.
     *
     * @return array<int, object> The recorded events
     */
    public function releaseEvents(): array
    {
        $events = $this->recordedEvents;
        $this->recordedEvents = [];

        return $events;
    }
}
