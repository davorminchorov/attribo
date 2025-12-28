<?php

namespace AffiliatePortal\OrdersEarnings;

use App\Bus\Query;

readonly class GetAffiliateEarningsQuery implements Query
{
    public function __construct(public int $affiliateId) {}
}
