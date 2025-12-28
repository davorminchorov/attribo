<?php

namespace Integration\RefundProcessing;

use App\Bus\Command;
use Carbon\Carbon;
use Integration\Money;

readonly class ProcessRefundCommand implements Command
{
    public function __construct(
        public int $workspaceId,
        public string $orderExternalId,
        public string $eventId,
        public Money $refundAmount,
        public Carbon $occurredAt
    ) {}
}
