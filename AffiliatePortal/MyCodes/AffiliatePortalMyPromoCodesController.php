<?php

namespace AffiliatePortal\MyCodes;

use App\Http\Controllers\Controller;
use App\Models\Affiliate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use MerchantPortal\PromoCodeManagement\MerchantPortalPromoCode;

class AffiliatePortalMyPromoCodesController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $affiliate = Affiliate::query()
            ->where('user_id', $user->id)
            ->firstOrFail();

        $promoCodes = MerchantPortalPromoCode::query()
            ->where('affiliate_id', $affiliate->id)
            ->get();

        return response()->json($promoCodes);
    }
}
