<?php

namespace AffiliatePortal\MyCodes;

use App\Bus\Query;

readonly class GetAffiliatePromoCodesQuery implements Query
{
    public function __construct(public int $affiliateId) {}
}
