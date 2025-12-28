<?php

namespace Commission;

use App\Bus\Command;

readonly class RecordCommissionCommand implements Command
{
    public function __construct(
        public int $orderId,
        public int $attributionId
    ) {}
}
