<?php

declare(strict_types=1);

namespace AffiliatePortal\Dashboard;

use AffiliatePortal\CommissionEntry;
use Illuminate\Support\Facades\DB;
use MerchantPortal\PromoCodeManagement\PromoCode;

final readonly class GetAffiliateDashboardHandler
{
    public function handle(GetAffiliateDashboardQuery $query): AffiliateDashboardDTO
    {
        $totalOwedByCurrency = CommissionEntry::query()
            ->where('affiliate_id', $query->affiliateId)
            ->select('currency', DB::raw('SUM(amount) as total'))
            ->groupBy('currency')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->currency => (int) $row->total]);

        $activeCodes = PromoCode::query()
            ->where('affiliate_id', $query->affiliateId)
            ->where('status', 'active')
            ->pluck('code');

        return new AffiliateDashboardDTO(
            totalOwedByCurrency: $totalOwedByCurrency,
            activeCodes: $activeCodes
        );
    }
}
