<?php

namespace MerchantPortal\Reporting;

use Commission\CommissionEntry;
use MerchantPortal\Order;

final readonly class GetWorkspaceSummaryHandler
{
    public function handle(GetWorkspaceSummaryQuery $query): WorkspaceSummary
    {
        // Single query for order metrics
        $orderMetrics = Order::query()
            ->where('workspace_id', $query->workspaceId)
            ->where('attribution_status', 'attributed')
            ->selectRaw('SUM(total_denars) as total_revenue, COUNT(*) as usage_count')
            ->first();

        // Single query for commission total
        $commissionOwed = CommissionEntry::query()
            ->where('workspace_id', $query->workspaceId)
            ->sum('amount_denars');

        return new WorkspaceSummary(
            revenue: (int) ($orderMetrics->total_revenue ?? 0),
            commissionOwed: (int) $commissionOwed,
            usageCount: (int) ($orderMetrics->usage_count ?? 0)
        );
    }
}
