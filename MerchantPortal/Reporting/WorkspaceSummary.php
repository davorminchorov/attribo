<?php

namespace MerchantPortal\Reporting;

readonly class WorkspaceSummary
{
    public function __construct(
        public int $revenue,
        public int $commissionOwed,
        public int $usageCount
    ) {}
}
