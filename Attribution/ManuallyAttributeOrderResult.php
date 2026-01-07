<?php

namespace Attribution;

final readonly class ManuallyAttributeOrderResult
{
    public function __construct(
        public OrderAttributionState $attribution
    ) {}
}
