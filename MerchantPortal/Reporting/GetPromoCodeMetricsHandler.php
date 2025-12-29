<?php

namespace MerchantPortal\Reporting;

use Illuminate\Database\ConnectionInterface;
use MerchantPortal\PromoCodeManagement\PromoCode;

final readonly class GetPromoCodeMetricsHandler
{
    public function __construct(
        private ConnectionInterface $db
    ) {}

    /**
     * @return array<PromoCodeMetrics>
     */
    public function handle(GetPromoCodeMetricsQuery $query): array
    {
        // Single optimized query with subqueries - NO N+1!
        $metrics = PromoCode::query()
            ->where('promo_codes.workspace_id', $query->workspaceId)
            ->with('affiliate:id,display_name')
            ->select([
                'promo_codes.id',
                'promo_codes.code',
                'promo_codes.affiliate_id',
                $this->db->raw('(SELECT COALESCE(SUM(orders.total_denars), 0) FROM orders INNER JOIN order_attributions ON orders.id = order_attributions.order_id WHERE order_attributions.promo_code_id = promo_codes.id AND orders.attribution_status = \'attributed\') as total_revenue'),
                $this->db->raw('(SELECT COALESCE(SUM(commission_entries.amount_denars), 0) FROM commission_entries INNER JOIN orders ON commission_entries.order_id = orders.id INNER JOIN order_attributions ON orders.id = order_attributions.order_id WHERE order_attributions.promo_code_id = promo_codes.id) as total_commission'),
                $this->db->raw('(SELECT COUNT(*) FROM order_attributions WHERE order_attributions.promo_code_id = promo_codes.id) as usage_count'),
            ])
            ->get();

        return $metrics->map(fn ($promoCode): PromoCodeMetrics => new PromoCodeMetrics(
            id: $promoCode->id,
            code: $promoCode->code,
            affiliateName: $promoCode->affiliate->display_name,
            revenue: (int) $promoCode->total_revenue,
            commissionOwed: (int) $promoCode->total_commission,
            usageCount: (int) $promoCode->usage_count
        ))->all();
    }
}
