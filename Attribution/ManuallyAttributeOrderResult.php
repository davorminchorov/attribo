<?php

namespace Attribution;

readonly class ManuallyAttributeOrderResult
{
    public function __construct(
        public OrderAttribution $attribution
    ) {}
}
