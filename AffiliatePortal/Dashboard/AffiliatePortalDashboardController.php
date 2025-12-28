<?php

namespace AffiliatePortal\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Affiliate;
use App\Models\CommissionEntry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use MerchantPortal\PromoCodeManagement\MerchantPortalPromoCode;

class AffiliatePortalDashboardController extends Controller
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

        $activeCodes = MerchantPortalPromoCode::query()
            ->where('affiliate_id', $affiliate->id)
            ->where('status', 'active')
            ->pluck('code');

        return response()->json([
            'total_owed' => (int) $totalOwed,
            'active_codes' => $activeCodes,
        ]);
    }
}
