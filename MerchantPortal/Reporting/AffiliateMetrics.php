<?php

namespace MerchantPortal\Reporting;

readonly class AffiliateMetrics
{
    public function __construct(
        public int $id,
        public string $displayName,
        public int $revenue,
        public int $commissionOwed,
        public int $usageCount
    ) {}
}
