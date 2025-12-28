<?php

namespace Commission;

use App\Bus\Command;

readonly class RecordRefundAdjustmentCommand implements Command
{
    public function __construct(
        public int $orderId,
        public int $refundedDenars,
        public string $externalEventId
    ) {}
}
