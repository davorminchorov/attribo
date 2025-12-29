<?php

namespace AffiliatePortal\OrdersEarnings;

use DateTimeImmutable;

final readonly class CommissionEntryDTO
{
    public function __construct(
        public int $id,
        public ?string $orderExternalId,
        public ?int $orderTotal,
        public int $amount,
        public string $type,
        public ?string $reason,
        public DateTimeImmutable $occurredAt
    ) {}
}
