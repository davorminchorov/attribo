<?php

namespace Attribution;

final readonly class OrderAttributionState
{
    public function __construct(
        public int $id,
        public int $orderId,
        public ?int $promoCodeId,
        public int $affiliateId,
        public string $attributionMethod,
        public \DateTimeInterface $attributedAt,
    ) {}
}
