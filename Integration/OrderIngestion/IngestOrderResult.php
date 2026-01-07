<?php

namespace Integration\OrderIngestion;

use Integration\OrderState;

final readonly class IngestOrderResult
{
    public function __construct(
        public OrderState $orderState,
        public bool $isIdempotent
    ) {}
}
