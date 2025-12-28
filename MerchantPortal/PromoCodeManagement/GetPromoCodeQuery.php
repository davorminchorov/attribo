<?php

namespace MerchantPortal\PromoCodeManagement;

use App\Bus\Query;

readonly class GetPromoCodeQuery implements Query
{
    public function __construct(public int $promoCodeId) {}
}
