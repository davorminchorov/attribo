<?php

namespace Attribution;

use DateTimeInterface;

final readonly class OrderAttributionState
{
    public function __construct(
        public ?int $id,
        public int $orderId,
        public ?int $promoCodeId,
        public int $affiliateId,
        public AttributionMethod $attributionMethod,
        public DateTimeInterface $attributedAt,
        public ?DateTimeInterface $createdAt = null,
        public ?DateTimeInterface $updatedAt = null,
    ) {}

    public static function fromEloquent(OrderAttribution $attribution): self
    {
        return new self(
            id: $attribution->id,
            orderId: $attribution->order_id,
            promoCodeId: $attribution->promo_code_id,
            affiliateId: $attribution->affiliate_id,
            attributionMethod: AttributionMethod::from($attribution->attribution_method),
            attributedAt: $attribution->attributed_at,
            createdAt: $attribution->created_at,
            updatedAt: $attribution->updated_at,
        );
    }

    public function toEloquentArray(): array
    {
        return [
            'order_id' => $this->orderId,
            'promo_code_id' => $this->promoCodeId,
            'affiliate_id' => $this->affiliateId,
            'attribution_method' => $this->attributionMethod->value,
            'attributed_at' => $this->attributedAt,
        ];
    }
}
