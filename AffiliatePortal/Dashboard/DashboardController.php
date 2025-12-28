<?php

namespace AffiliatePortal\Dashboard;

use AffiliatePortal\Affiliate;
use AffiliatePortal\CommissionEntry;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use MerchantPortal\PromoCodeManagement\PromoCode;

class DashboardController extends Controller
{
    public function summary(Request $request): JsonResponse
    {
        $user = $request->user();
        $affiliate = Affiliate::query()
            ->where('user_id', $user->id)
            ->firstOrFail();

        $totalOwed = CommissionEntry::query()
            ->where('affiliate_id', $affiliate->id)
            ->sum('amount_denars');

        $activeCodes = PromoCode::query()
            ->where('affiliate_id', $affiliate->id)
            ->where('status', 'active')
            ->pluck('code');

        return new JsonResponse([
            'total_owed' => (int) $totalOwed,
            'active_codes' => $activeCodes,
        ]);
    }
}
