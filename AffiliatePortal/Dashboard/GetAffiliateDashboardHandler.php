<?php

namespace AffiliatePortal\Dashboard;

use AffiliatePortal\CommissionEntry;
use MerchantPortal\PromoCodeManagement\PromoCode;

final readonly class GetAffiliateDashboardHandler
{
    public function handle(GetAffiliateDashboardQuery $query): AffiliateDashboardDTO
    {
        $totalOwed = CommissionEntry::query()
            ->where('affiliate_id', $query->affiliateId)
            ->sum('amount_denars');

        $activeCodes = PromoCode::query()
            ->where('affiliate_id', $query->affiliateId)
            ->where('status', 'active')
            ->pluck('code');

        return new AffiliateDashboardDTO(
            totalOwed: (int) $totalOwed,
            activeCodes: $activeCodes
        );
    }
}
