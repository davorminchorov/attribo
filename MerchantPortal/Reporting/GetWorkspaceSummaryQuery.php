<?php

namespace MerchantPortal\Reporting;

use App\Bus\Query;

readonly class GetWorkspaceSummaryQuery implements Query
{
    public function __construct(
        public int $workspaceId
    ) {}
}
