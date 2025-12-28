<?php

namespace MerchantPortal\Reporting;

readonly class PromoCodeMetrics
{
    public function __construct(
        public int $id,
        public string $code,
        public string $affiliateName,
        public int $revenue,
        public int $commissionOwed,
        public int $usageCount
    ) {}
}
