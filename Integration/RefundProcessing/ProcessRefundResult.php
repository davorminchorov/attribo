<?php

namespace Integration\RefundProcessing;

use Integration\Order;

readonly class ProcessRefundResult
{
    public function __construct(
        public Order $order,
        public bool $isIdempotent
    ) {}
}
