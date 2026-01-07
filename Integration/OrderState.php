<?php

namespace Integration;

use DateTimeInterface;

final readonly class OrderState
{
    public function __construct(
        public ?int $id,
        public int $workspaceId,
        public string $externalId,
        public ?string $externalEventId,
        public OrderStatus $status,
        public bool $needsReview,
        public ?string $promoCodeText,
        public AttributionStatus $attributionStatus,
        public OrderTotals $totals,
        public DateTimeInterface $occurredAt,
        public ?DateTimeInterface $createdAt = null,
        public ?DateTimeInterface $updatedAt = null,
    ) {}

    public static function fromEloquent(Order $order): self
    {
        return new self(
            id: $order->id,
            workspaceId: $order->workspace_id,
            externalId: $order->external_id,
            externalEventId: $order->external_event_id,
            status: OrderStatus::from($order->status),
            needsReview: $order->needs_review,
            promoCodeText: $order->promo_code_text,
            attributionStatus: AttributionStatus::from($order->attribution_status),
            totals: $order->getTotals(),
            occurredAt: $order->occurred_at,
            createdAt: $order->created_at,
            updatedAt: $order->updated_at,
        );
    }

    public function toEloquentArray(): array
    {
        return [
            'workspace_id' => $this->workspaceId,
            'external_id' => $this->externalId,
            'external_event_id' => $this->externalEventId,
            'status' => $this->status->value,
            'needs_review' => $this->needsReview,
            'promo_code_text' => $this->promoCodeText,
            'attribution_status' => $this->attributionStatus->value,
            'currency' => $this->totals->currency()->value,
            'subtotal_amount' => $this->totals->subtotal->toMinorUnits(),
            'discount_amount' => $this->totals->discount->toMinorUnits(),
            'tax_amount' => $this->totals->tax->toMinorUnits(),
            'shipping_amount' => $this->totals->shipping->toMinorUnits(),
            'total_amount' => $this->totals->total->toMinorUnits(),
            'occurred_at' => $this->occurredAt,
        ];
    }
}
