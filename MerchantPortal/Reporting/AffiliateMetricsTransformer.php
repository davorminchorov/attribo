<?php

namespace MerchantPortal\Reporting;

final readonly class AffiliateMetricsTransformer
{
    public function transform(AffiliateMetrics $metric): array
    {
        return [
            'id' => $metric->id,
            'display_name' => $metric->displayName,
            'revenue' => $metric->revenue,
            'commission_owed' => $metric->commissionOwed,
            'usage_count' => $metric->usageCount,
        ];
    }

    public function transformMany(array $metrics): array
    {
        return array_map(fn ($metric) => $this->transform($metric), $metrics);
    }
}
