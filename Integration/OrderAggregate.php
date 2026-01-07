<?php

namespace Integration;

use Attribution\AttributionMethod;
use Attribution\OrderAttributionState;
use Attribution\PromoCodeState;
use Commission\CommissionEntryState;
use DateTimeImmutable;
use DateTimeInterface;
use Integration\Events\OrderIngested;
use Integration\Events\OrderMarkedForReview;
use Integration\Events\OrderRefunded;
use MerchantPortal\ContractConfiguration\AffiliateContractState;

final readonly class OrderAggregate
{
    /**
     * @param array<int, object> $recordedEvents
     */
    private function __construct(
        public OrderState $state,
        public array $recordedEvents = [],
    ) {}

    public static function fromState(OrderState $state): self
    {
        return new self(state: $state);
    }

    /**
     * Check if this order can be attributed to an affiliate.
     *
     * An order can be attributed if it is currently unattributed and has a promo code.
     */
    public function canBeAttributed(): bool
    {
        return $this->state->attributionStatus === AttributionStatus::Unattributed
            && $this->state->promoCodeText !== null;
    }

    /**
     * Mark this order as needing manual review.
     *
     * This is typically used when there are discrepancies or issues that require
     * merchant intervention (e.g., totals mismatch, missing contract).
     *
     * @param string $reason The reason this order needs review (e.g., 'no_contract', 'zero_total')
     */
    public function markAsNeedsReview(string $reason = 'unknown'): self
    {
        $newState = new OrderState(
            id: $this->state->id,
            workspaceId: $this->state->workspaceId,
            externalId: $this->state->externalId,
            externalEventId: $this->state->externalEventId,
            status: $this->state->status,
            needsReview: true,
            promoCodeText: $this->state->promoCodeText,
            attributionStatus: $this->state->attributionStatus,
            totals: $this->state->totals,
            occurredAt: $this->state->occurredAt,
            createdAt: $this->state->createdAt,
            updatedAt: $this->state->updatedAt,
        );

        $event = new OrderMarkedForReview(
            orderId: $this->state->id,
            reason: $reason,
            occurredAt: new DateTimeImmutable
        );

        return new self(
            state: $newState,
            recordedEvents: [...$this->recordedEvents, $event]
        );
    }

    /**
     * Process a refund for this order and update its status.
     *
     * The order status will be set to:
     * - Refunded: if the refund amount equals or exceeds the order total
     * - PartiallyRefunded: if the refund amount is less than the order total
     */
    public function refund(Money $refundAmount): self
    {
        $total = $this->state->totals->total;

        $newStatus = $refundAmount->isGreaterThan($total) || $refundAmount->equals($total)
            ? OrderStatus::Refunded
            : OrderStatus::PartiallyRefunded;

        $newState = new OrderState(
            id: $this->state->id,
            workspaceId: $this->state->workspaceId,
            externalId: $this->state->externalId,
            externalEventId: $this->state->externalEventId,
            status: $newStatus,
            needsReview: $this->state->needsReview,
            promoCodeText: $this->state->promoCodeText,
            attributionStatus: $this->state->attributionStatus,
            totals: $this->state->totals,
            occurredAt: $this->state->occurredAt,
            createdAt: $this->state->createdAt,
            updatedAt: $this->state->updatedAt,
        );

        $event = new OrderRefunded(
            orderId: $this->state->id,
            refundAmount: $refundAmount,
            newStatus: $newStatus->value,
            occurredAt: new DateTimeImmutable
        );

        return new self(
            state: $newState,
            recordedEvents: [...$this->recordedEvents, $event]
        );
    }

    /**
     * Attribute this order to an affiliate using a promo code.
     *
     * @return array{aggregate: self, attribution: OrderAttributionState|null}
     */
    public function attributeToAffiliate(PromoCodeState $promoCode, AttributionMethod $method): array
    {
        // Business rule: Can only attribute unattributed orders with promo code
        if (!$this->canBeAttributed()) {
            return ['aggregate' => $this, 'attribution' => null];
        }

        // Create attribution state
        $attributionState = new OrderAttributionState(
            id: null, // Will be set by repository
            orderId: $this->state->id,
            promoCodeId: $promoCode->id,
            affiliateId: $promoCode->affiliateId,
            attributionMethod: $method,
            attributedAt: new DateTimeImmutable,
        );

        // Update order state
        $newState = new OrderState(
            id: $this->state->id,
            workspaceId: $this->state->workspaceId,
            externalId: $this->state->externalId,
            externalEventId: $this->state->externalEventId,
            status: $this->state->status,
            needsReview: $this->state->needsReview,
            promoCodeText: $this->state->promoCodeText,
            attributionStatus: AttributionStatus::Attributed,
            totals: $this->state->totals,
            occurredAt: $this->state->occurredAt,
            createdAt: $this->state->createdAt,
            updatedAt: $this->state->updatedAt,
        );

        // Note: Event will be recorded after attribution is persisted and has ID
        return [
            'aggregate' => new self(state: $newState, recordedEvents: $this->recordedEvents),
            'attribution' => $attributionState
        ];
    }

    /**
     * Manually attribute (or re-attribute) this order to an affiliate.
     *
     * @return array{aggregate: self, attribution: OrderAttributionState}
     */
    public function manuallyAttributeToAffiliate(
        int $affiliateId,
        ?int $promoCodeId,
        AttributionMethod $method
    ): array {
        // Create new attribution state
        $attributionState = new OrderAttributionState(
            id: null, // Will be set by repository
            orderId: $this->state->id,
            promoCodeId: $promoCodeId,
            affiliateId: $affiliateId,
            attributionMethod: $method,
            attributedAt: new DateTimeImmutable,
        );

        // Update order state
        $newState = new OrderState(
            id: $this->state->id,
            workspaceId: $this->state->workspaceId,
            externalId: $this->state->externalId,
            externalEventId: $this->state->externalEventId,
            status: $this->state->status,
            needsReview: $this->state->needsReview,
            promoCodeText: $this->state->promoCodeText,
            attributionStatus: AttributionStatus::Attributed,
            totals: $this->state->totals,
            occurredAt: $this->state->occurredAt,
            createdAt: $this->state->createdAt,
            updatedAt: $this->state->updatedAt,
        );

        return [
            'aggregate' => new self(state: $newState, recordedEvents: $this->recordedEvents),
            'attribution' => $attributionState
        ];
    }

    /**
     * Ingest order data from external system.
     *
     * This is used for both creating new orders and updating existing ones.
     * Records OrderIngested event if order can be attributed.
     */
    public function ingest(
        OrderTotals $totals,
        string $externalEventId,
        OrderStatus $status,
        ?string $promoCode,
        ?DateTimeInterface $occurredAt = null
    ): self {
        // Business rule: Set occurred_at for new orders only
        $finalOccurredAt = $this->state->id === null && $occurredAt
            ? $occurredAt
            : $this->state->occurredAt;

        // Set default attribution status for new orders
        $finalAttributionStatus = $this->state->attributionStatus ?? AttributionStatus::Unattributed;

        $newState = new OrderState(
            id: $this->state->id,
            workspaceId: $this->state->workspaceId,
            externalId: $this->state->externalId,
            externalEventId: $externalEventId,
            status: $status,
            needsReview: $totals->needsReview(),
            promoCodeText: $promoCode,
            attributionStatus: $finalAttributionStatus,
            totals: $totals,
            occurredAt: $finalOccurredAt,
            createdAt: $this->state->createdAt,
            updatedAt: $this->state->updatedAt,
        );

        $newAggregate = new self(state: $newState, recordedEvents: $this->recordedEvents);

        // Record event only if order can be attributed
        if ($newAggregate->canBeAttributed()) {
            $event = new OrderIngested(
                orderId: $this->state->id,
                externalId: $this->state->externalId,
                promoCode: $promoCode,
                total: $totals->total,
                occurredAt: new DateTimeImmutable
            );

            return new self(
                state: $newState,
                recordedEvents: [...$this->recordedEvents, $event]
            );
        }

        return $newAggregate;
    }

    /**
     * Record commission for this order using the given contract.
     *
     * @return array{aggregate: self, commission: CommissionEntryState|null}
     */
    public function recordCommission(
        ?AffiliateContractState $contract,
        OrderAttributionState $attribution,
        string $externalEventId
    ): array {
        // Business rule: Cannot record commission without a contract
        if (!$contract) {
            $updatedAggregate = $this->markAsNeedsReview('no_contract');
            return ['aggregate' => $updatedAggregate, 'commission' => null];
        }

        // Business rule: Contract must be active for this order's date
        if (!$contract->isActiveAt($this->state->occurredAt)) {
            $updatedAggregate = $this->markAsNeedsReview('no_contract');
            return ['aggregate' => $updatedAggregate, 'commission' => null];
        }

        // Calculate commission using contract
        $commission = $contract->calculateCommission($this->state->totals);
        $amountMinorUnits = $commission->toMinorUnits();
        $currency = $commission->currency();

        // Create commission entry state
        $commissionState = new CommissionEntryState(
            id: null, // Will be set by repository
            workspaceId: $this->state->workspaceId,
            affiliateId: $attribution->affiliateId,
            orderId: $this->state->id,
            externalEventId: $externalEventId,
            type: 'earning',
            reason: 'order_paid',
            amount: $amountMinorUnits,
            currency: $currency,
            occurredAt: $this->state->occurredAt,
            ruleSnapshot: [
                'contract_id' => $contract->id,
                'commission_type' => $contract->commissionType,
                'config' => $contract->config,
                'starts_at' => $contract->startsAt?->toIso8601String(),
                'ends_at' => $contract->endsAt?->toIso8601String(),
            ],
        );

        // Note: Event will be recorded after commission is persisted and has ID
        return [
            'aggregate' => $this,
            'commission' => $commissionState
        ];
    }

    /**
     * Record a refund adjustment for this order.
     *
     * This method validates that the order total is valid for processing a refund adjustment.
     * If the total is zero or negative, the order is marked for review and no adjustment is created.
     *
     * @return array{aggregate: self, adjustment: CommissionEntryState|null}
     */
    public function recordRefundAdjustment(
        CommissionEntryState $originalEarning,
        int $refundedAmount,
        string $externalEventId
    ): array {
        // Business rule: Cannot process refund adjustments for orders with zero or negative totals
        if ($this->state->totals->total->toMinorUnits() <= 0) {
            $updatedAggregate = $this->markAsNeedsReview('zero_total');
            return ['aggregate' => $updatedAggregate, 'adjustment' => null];
        }

        // Calculate refund ratio
        $orderTotalAmount = $this->state->totals->total->toMinorUnits();
        $ratio = $orderTotalAmount > 0
            ? min(max($refundedAmount / $orderTotalAmount, 0), 1)
            : 0;

        // Calculate adjustment amount (negative)
        $adjustmentAmount = -(int) round($originalEarning->amount * $ratio);

        // Create adjustment entry state
        $adjustmentState = new CommissionEntryState(
            id: null, // Will be set by repository
            workspaceId: $this->state->workspaceId,
            affiliateId: $originalEarning->affiliateId,
            orderId: $this->state->id,
            externalEventId: $externalEventId,
            type: 'adjustment',
            reason: 'refund',
            amount: $adjustmentAmount,
            currency: $this->state->totals->currency(),
            occurredAt: new DateTimeImmutable,
            ruleSnapshot: array_merge($originalEarning->ruleSnapshot ?? [], [
                'refunded_amount' => $refundedAmount,
                'refund_ratio' => $ratio,
                'original_earning_id' => $originalEarning->id,
            ]),
        );

        return [
            'aggregate' => $this,
            'adjustment' => $adjustmentState
        ];
    }

    /**
     * Add an event to be recorded.
     */
    public function withEvent(object $event): self
    {
        return new self(
            state: $this->state,
            recordedEvents: [...$this->recordedEvents, $event]
        );
    }

    /**
     * Release all recorded events.
     *
     * @return array<int, object>
     */
    public function releaseEvents(): array
    {
        return $this->recordedEvents;
    }

    /**
     * Clear all recorded events.
     */
    public function clearEvents(): self
    {
        return new self(
            state: $this->state,
            recordedEvents: []
        );
    }
}
