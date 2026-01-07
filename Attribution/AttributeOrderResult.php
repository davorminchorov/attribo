<?php

namespace Attribution;

final readonly class AttributeOrderResult
{
    public function __construct(
        public ?OrderAttributionState $attribution,
        public bool $wasAttributed
    ) {}
}
