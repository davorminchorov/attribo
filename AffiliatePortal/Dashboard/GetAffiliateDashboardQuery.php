<?php

namespace AffiliatePortal\Dashboard;

use App\Bus\Query;

readonly class GetAffiliateDashboardQuery implements Query
{
    public function __construct(public int $affiliateId) {}
}
