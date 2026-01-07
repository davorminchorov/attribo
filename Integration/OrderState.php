<?php

namespace Integration;

use App\Shared\Currency;

final readonly class OrderState
{
    public function __construct(
        public int $id,
        public int $workspaceId,
        public string $externalId,
        public string $externalEventId,
        public string $status,
        public bool $needsReview,
        public ?string $promoCodeText,
        public string $attributionStatus,
        public Currency $currency,
        public int $subtotalAmount,
        public int $discountAmount,
        public int $taxAmount,
        public int $shippingAmount,
        public int $totalAmount,
        public \DateTimeInterface $occurredAt,
    ) {}
}
