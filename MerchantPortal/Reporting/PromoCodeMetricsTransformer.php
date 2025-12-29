<?php

namespace MerchantPortal\Reporting;

final readonly class PromoCodeMetricsTransformer
{
    public function transform(PromoCodeMetrics $metric): array
    {
        return [
            'id' => $metric->id,
            'code' => $metric->code,
            'affiliate_name' => $metric->affiliateName,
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
