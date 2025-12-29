<?php

declare(strict_types=1);

namespace AffiliatePortal\OrdersEarnings;

use App\Shared\Currency;
use DateTimeImmutable;

final readonly class CommissionEntryDTO
{
    public function __construct(
        public int $id,
        public ?string $orderExternalId,
        public ?int $orderTotal,
        public ?Currency $orderCurrency,
        public int $amount,
        public Currency $currency,
        public string $type,
        public ?string $reason,
        public DateTimeImmutable $occurredAt
    ) {}
}
