<?php

namespace Integration\OrderIngestion;

use Integration\Order;

readonly class IngestOrderResult
{
    public function __construct(
        public Order $order,
        public bool $isIdempotent
    ) {}
}
