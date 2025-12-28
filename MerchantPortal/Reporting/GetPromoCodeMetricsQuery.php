<?php

namespace MerchantPortal\Reporting;

use App\Bus\Query;

readonly class GetPromoCodeMetricsQuery implements Query
{
    public function __construct(
        public int $workspaceId
    ) {}
}
