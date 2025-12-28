<?php

namespace Attribution;

use App\Bus\Command;

readonly class AttributeOrderCommand implements Command
{
    public function __construct(
        public int $orderId
    ) {}
}
