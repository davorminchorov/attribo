<?php

namespace Attribution;

use App\Bus\Command;

readonly class ManuallyAttributeOrderCommand implements Command
{
    public function __construct(
        public int $orderId,
        public int $affiliateId,
        public ?int $promoCodeId = null
    ) {}
}
