<?php

namespace MerchantPortal\Reporting;

use Illuminate\Database\ConnectionInterface;
use MerchantPortal\Affiliate;

final readonly class GetAffiliateMetricsHandler
{
    public function __construct(
        private ConnectionInterface $db
    ) {}

    /**
     * @return array<AffiliateMetrics>
     */
    public function handle(GetAffiliateMetricsQuery $query): array
    {
        // Single optimized query with subqueries - NO N+1!
        // NOTE: This sums across all currencies. For proper multi-currency reporting,
        // restructure to return separate totals per currency.
        $metrics = Affiliate::query()
            ->where('workspace_id', $query->workspaceId)
            ->select([
                'affiliates.id',
                'affiliates.display_name',
                $this->db->raw('(SELECT COALESCE(SUM(amount), 0) FROM commission_entries WHERE commission_entries.affiliate_id = affiliates.id) as total_commission'),
                $this->db->raw('(SELECT COALESCE(SUM(orders.total_amount), 0) FROM orders INNER JOIN order_attributions ON orders.id = order_attributions.order_id WHERE order_attributions.affiliate_id = affiliates.id AND orders.attribution_status = \'attributed\') as total_revenue'),
                $this->db->raw('(SELECT COUNT(*) FROM order_attributions WHERE order_attributions.affiliate_id = affiliates.id) as usage_count'),
            ])
            ->get();

        return $metrics->map(fn ($affiliate): AffiliateMetrics => new AffiliateMetrics(
            id: $affiliate->id,
            displayName: $affiliate->display_name,
            revenue: (int) $affiliate->total_revenue,
            commissionOwed: (int) $affiliate->total_commission,
            usageCount: (int) $affiliate->usage_count
        ))->all();
    }
}
