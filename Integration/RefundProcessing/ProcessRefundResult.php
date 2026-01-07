<?php

namespace Integration\RefundProcessing;

use Integration\OrderState;

final readonly class ProcessRefundResult
{
    public function __construct(
        public OrderState $orderState,
        public bool $isIdempotent
    ) {}
}
