<?php

namespace Attribution;

readonly class AttributeOrderResult
{
    public function __construct(
        public ?OrderAttribution $attribution,
        public bool $wasAttributed
    ) {}
}
