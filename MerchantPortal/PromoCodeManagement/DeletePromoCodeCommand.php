<?php

namespace MerchantPortal\PromoCodeManagement;

use App\Bus\Command;

readonly class DeletePromoCodeCommand implements Command
{
    public function __construct(public int $promoCodeId) {}
}
