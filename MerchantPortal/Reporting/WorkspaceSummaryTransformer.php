<?php

namespace MerchantPortal\Reporting;

final readonly class WorkspaceSummaryTransformer
{
    public function transform(WorkspaceSummary $summary): array
    {
        return [
            'revenue' => $summary->revenue,
            'commission_owed' => $summary->commissionOwed,
            'usage_count' => $summary->usageCount,
        ];
    }
}
