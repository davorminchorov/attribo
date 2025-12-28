<?php

namespace Integration\OrderIngestion;

use App\Bus\Command;
use Carbon\Carbon;
use Integration\Money;
use Integration\OrderStatus;

readonly class IngestOrderCommand implements Command
{
    public function __construct(
        public int $workspaceId,
        public string $externalId,
        public string $eventId,
        public OrderStatus $status,
        public ?string $promoCode,
        public Money $subtotal,
        public Money $discount,
        public Money $tax,
        public Money $shipping,
        public Money $total,
        public Carbon $occurredAt
    ) {}
}
