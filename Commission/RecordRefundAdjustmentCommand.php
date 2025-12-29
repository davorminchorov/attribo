<?php

namespace Commission;

use App\Bus\Command;
use App\Shared\Currency;

readonly class RecordRefundAdjustmentCommand implements Command
{
    public function __construct(
        public int $orderId,
        public int $refundedAmount,
        public Currency $currency,
        public string $externalEventId
    ) {}
}
