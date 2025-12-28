<?php

namespace MerchantPortal\PromoCodeManagement;

use App\Bus\Command;

readonly class CreatePromoCodeCommand implements Command
{
    public function __construct(
        public int $workspaceId,
        public ?int $affiliateId,
        public string $code,
        public string $status
    ) {}
}
