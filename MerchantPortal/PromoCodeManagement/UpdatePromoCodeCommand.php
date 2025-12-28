<?php

namespace MerchantPortal\PromoCodeManagement;

use App\Bus\Command;

readonly class UpdatePromoCodeCommand implements Command
{
    public function __construct(
        public int $promoCodeId,
        public ?int $affiliateId,
        public string $code,
        public string $status
    ) {}
}
