<?php

namespace MerchantPortal\Reporting;

use App\Bus\Query;

readonly class GetAffiliateMetricsQuery implements Query
{
    public function __construct(
        public int $workspaceId
    ) {}
}
