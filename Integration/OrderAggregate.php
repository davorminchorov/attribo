<?php

namespace Integration;

use Attribution\AttributionMethod;
use Attribution\OrderAttributionState;
use Attribution\PromoCodeState;
use Commission\CommissionEntryState;
use Commission\Events\CommissionRecorded;
use Integration\Events\OrderIngested;
use Integration\Events\OrderMarkedForReview;
use Integration\Events\OrderRefunded;
use Integration\Exceptions\UnknownCommissionTypeException;
use MerchantPortal\ContractConfiguration\AffiliateContractState;

final readonly class OrderAggregate
{
    /**
     * @param array<int, object> $recordedEvents
     */
    private function __construct(
        public OrderState $state,
        private array $recordedEvents = [],
    ) {}

    public static function fromState(OrderState $state): self
    {
        return new self($state);
    }

    /**
     * Get order totals as a value object.
     */
    public function getTotals(): OrderTotals
    {
        return OrderTotals::fromRaw(
            $this->state->subtotalAmount,
            $this->state->discountAmount,
            $this->state->taxAmount,
            $this->state->shippingAmount,
            $this->state->totalAmount,
            $this->state->currency
        );
    }

    /**
     * Check if this order can be attributed to an affiliate.
     *
     * An order can be attributed if it is currently unattributed and has a promo code.
     */
    public function canBeAttributed(): bool
    {
        return $this->state->attributionStatus === AttributionStatus::Unattributed->value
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
            currency: $this->state->currency,
            subtotalAmount: $this->state->subtotalAmount,
            discountAmount: $this->state->discountAmount,
            taxAmount: $this->state->taxAmount,
            shippingAmount: $this->state->shippingAmount,
            totalAmount: $this->state->totalAmount,
            occurredAt: $this->state->occurredAt,
        );

        $event = new OrderMarkedForReview(
            orderId: $this->state->id,
            reason: $reason,
            occurredAt: new \DateTimeImmutable
        );

        return new self($newState, [...$this->recordedEvents, $event]);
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
        $total = Money::fromMinorUnits($this->state->totalAmount, $this->state->currency);

        $newStatus = $refundAmount->isGreaterThan($total) || $refundAmount->equals($total)
            ? OrderStatus::Refunded->value
            : OrderStatus::PartiallyRefunded->value;

        $newState = new OrderState(
            id: $this->state->id,
            workspaceId: $this->state->workspaceId,
            externalId: $this->state->externalId,
            externalEventId: $this->state->externalEventId,
            status: $newStatus,
            needsReview: $this->state->needsReview,
            promoCodeText: $this->state->promoCodeText,
            attributionStatus: $this->state->attributionStatus,
            currency: $this->state->currency,
            subtotalAmount: $this->state->subtotalAmount,
            discountAmount: $this->state->discountAmount,
            taxAmount: $this->state->taxAmount,
            shippingAmount: $this->state->shippingAmount,
            totalAmount: $this->state->totalAmount,
            occurredAt: $this->state->occurredAt,
        );

        $event = new OrderRefunded(
            orderId: $this->state->id,
            refundAmount: $refundAmount,
            newStatus: $newStatus,
            occurredAt: new \DateTimeImmutable
        );

        return new self($newState, [...$this->recordedEvents, $event]);
    }

    /**
     * Attribute this order to an affiliate using a promo code.
     *
     * @return array{aggregate: self, attribution: OrderAttributionState|null}
     */
    public function attributeToAffiliate(PromoCodeState $promoCode, AttributionMethod $method): array
    {
        // Business rule: Can only attribute unattributed orders with promo code
        if (! $this->canBeAttributed()) {
            return [
                'aggregate' => $this,
                'attribution' => null,
            ];
        }

        // Create attribution state
        $attribution = new OrderAttributionState(
            id: 0, // Will be set by repository after persistence
            orderId: $this->state->id,
            promoCodeId: $promoCode->id,
            affiliateId: $promoCode->affiliateId,
            attributionMethod: $method->value,
            attributedAt: new \DateTimeImmutable,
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
            attributionStatus: AttributionStatus::Attributed->value,
            currency: $this->state->currency,
            subtotalAmount: $this->state->subtotalAmount,
            discountAmount: $this->state->discountAmount,
            taxAmount: $this->state->taxAmount,
            shippingAmount: $this->state->shippingAmount,
            totalAmount: $this->state->totalAmount,
            occurredAt: $this->state->occurredAt,
        );

        // Record event
        $event = new \Attribution\Events\OrderAttributed(
            orderId: $this->state->id,
            attributionId: 0, // Will be set by handler after persistence
            affiliateId: $attribution->affiliateId,
            attributionMethod: $method->value,
            occurredAt: new \DateTimeImmutable
        );

        return [
            'aggregate' => new self($newState, [...$this->recordedEvents, $event]),
            'attribution' => $attribution,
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
        $attribution = new OrderAttributionState(
            id: 0, // Will be set by repository after persistence
            orderId: $this->state->id,
            promoCodeId: $promoCodeId,
            affiliateId: $affiliateId,
            attributionMethod: $method->value,
            attributedAt: new \DateTimeImmutable,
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
            attributionStatus: AttributionStatus::Attributed->value,
            currency: $this->state->currency,
            subtotalAmount: $this->state->subtotalAmount,
            discountAmount: $this->state->discountAmount,
            taxAmount: $this->state->taxAmount,
            shippingAmount: $this->state->shippingAmount,
            totalAmount: $this->state->totalAmount,
            occurredAt: $this->state->occurredAt,
        );

        // Record event
        $event = new \Attribution\Events\OrderAttributed(
            orderId: $this->state->id,
            attributionId: 0, // Will be set by handler after persistence
            affiliateId: $attribution->affiliateId,
            attributionMethod: $method->value,
            occurredAt: new \DateTimeImmutable
        );

        return [
            'aggregate' => new self($newState, [...$this->recordedEvents, $event]),
            'attribution' => $attribution,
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
        ?\DateTimeInterface $occurredAt = null,
        bool $isNew = false
    ): self {
        // Business rule: Set occurred_at for new orders only
        $finalOccurredAt = $isNew && $occurredAt ? $occurredAt : $this->state->occurredAt;

        // Set default attribution status for new orders
        $attributionStatus = $this->state->attributionStatus ?? AttributionStatus::Unattributed->value;

        $newState = new OrderState(
            id: $this->state->id,
            workspaceId: $this->state->workspaceId,
            externalId: $this->state->externalId,
            externalEventId: $externalEventId,
            status: $status->value,
            needsReview: $totals->needsReview(),
            promoCodeText: $promoCode,
            attributionStatus: $attributionStatus,
            currency: $totals->currency(),
            subtotalAmount: $totals->subtotal->toMinorUnits(),
            discountAmount: $totals->discount->toMinorUnits(),
            taxAmount: $totals->tax->toMinorUnits(),
            shippingAmount: $totals->shipping->toMinorUnits(),
            totalAmount: $totals->total->toMinorUnits(),
            occurredAt: $finalOccurredAt,
        );

        $newAggregate = new self($newState, $this->recordedEvents);

        // Record event only if order can be attributed
        if ($newAggregate->canBeAttributed()) {
            $event = new OrderIngested(
                orderId: $this->state->id,
                externalId: $this->state->externalId,
                promoCode: $promoCode,
                total: Money::fromMinorUnits($newState->totalAmount, $newState->currency),
                occurredAt: new \DateTimeImmutable
            );

            return new self($newState, [...$this->recordedEvents, $event]);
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
        if (! $contract) {
            $updatedAggregate = $this->markAsNeedsReview('no_contract');

            return [
                'aggregate' => $updatedAggregate,
                'commission' => null,
            ];
        }

        // Business rule: Contract must be active for this order's date
        $isActive = $contract->startsAt === null || $contract->startsAt <= $this->state->occurredAt;
        if ($contract->endsAt !== null) {
            $isActive = $isActive && $contract->endsAt >= $this->state->occurredAt;
        }

        if (! $isActive) {
            $updatedAggregate = $this->markAsNeedsReview('no_contract');

            return [
                'aggregate' => $updatedAggregate,
                'commission' => null,
            ];
        }

        // Calculate commission using contract
        $totals = $this->getTotals();
        $commissionAmount = $this->calculateCommissionFromContract($contract, $totals);

        // Create commission entry state
        $commissionEntry = new CommissionEntryState(
            id: 0, // Will be set by repository after persistence
            workspaceId: $this->state->workspaceId,
            affiliateId: $attribution->affiliateId,
            orderId: $this->state->id,
            externalEventId: $externalEventId,
            type: 'earning',
            reason: 'order_paid',
            amount: $commissionAmount->toMinorUnits(),
            currency: $commissionAmount->currency()->value,
            occurredAt: $this->state->occurredAt,
            ruleSnapshot: [
                'contract_id' => $contract->id,
                'commission_type' => $contract->commissionType,
                'config' => $contract->config,
                'starts_at' => $contract->startsAt?->format(\DateTimeInterface::ATOM),
                'ends_at' => $contract->endsAt?->format(\DateTimeInterface::ATOM),
            ],
        );

        // Record event
        $event = new CommissionRecorded(
            orderId: $this->state->id,
            commissionId: 0, // Will be set by handler after persistence
            affiliateId: $attribution->affiliateId,
            amountMinorUnits: $commissionEntry->amount,
            currency: $commissionEntry->currency,
            occurredAt: new \DateTimeImmutable
        );

        return [
            'aggregate' => new self($this->state, [...$this->recordedEvents, $event]),
            'commission' => $commissionEntry,
        ];
    }

    /**
     * Calculate commission based on contract configuration.
     */
    private function calculateCommissionFromContract(AffiliateContractState $contract, OrderTotals $totals): Money
    {
        $netAmount = $totals->getNetAmount();
        $config = $contract->config;

        return match ($contract->commissionType) {
            'percentage' => $netAmount->percentage((float) $config['percentage']),
            'fixed' => Money::fromMinorUnits((int) $config['amount'], $totals->currency()),
            default => throw UnknownCommissionTypeException::create($contract->commissionType),
        };
    }

    /**
     * Record a refund adjustment for this order.
     *
     * This method validates that the order total is valid for processing a refund adjustment.
     * If the total is zero or negative, the order is marked for review and no adjustment is created.
     *
     * @return array{aggregate: self, adjustment: CommissionEntryState|null, originalEarning: CommissionEntryState}
     */
    public function recordRefundAdjustment(
        CommissionEntryState $originalEarning,
        int $refundedAmount,
        string $externalEventId
    ): array {
        // Business rule: Cannot process refund adjustments for orders with zero or negative totals
        if ($this->state->totalAmount <= 0) {
            $updatedAggregate = $this->markAsNeedsReview('zero_total');

            return [
                'aggregate' => $updatedAggregate,
                'adjustment' => null,
                'originalEarning' => $originalEarning,
            ];
        }

        // Calculate refund adjustment
        $refundRatio = $refundedAmount / $this->state->totalAmount;
        $adjustmentAmount = (int) round($originalEarning->amount * $refundRatio);

        // Create adjustment state
        $adjustment = new CommissionEntryState(
            id: 0, // Will be set by repository after persistence
            workspaceId: $this->state->workspaceId,
            affiliateId: $originalEarning->affiliateId,
            orderId: $this->state->id,
            externalEventId: $externalEventId,
            type: 'adjustment',
            reason: 'refund',
            amount: -$adjustmentAmount,
            currency: $originalEarning->currency,
            occurredAt: new \DateTimeImmutable,
            ruleSnapshot: [
                'original_earning_id' => $originalEarning->id,
                'refunded_amount' => $refundedAmount,
                'order_total' => $this->state->totalAmount,
                'refund_ratio' => $refundRatio,
            ],
        );

        return [
            'aggregate' => $this,
            'adjustment' => $adjustment,
            'originalEarning' => $originalEarning,
        ];
    }

    /**
     * Release and return all recorded events.
     *
     * @return array<int, object>
     */
    public function releaseEvents(): array
    {
        return $this->recordedEvents;
    }
}
