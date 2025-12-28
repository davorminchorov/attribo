<?php

namespace AffiliatePortal\MyCodes;

use AffiliatePortal\Affiliate;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use MerchantPortal\PromoCodeManagement\PromoCode;

class MyPromoCodesController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $affiliate = Affiliate::query()
            ->where('user_id', $user->id)
            ->firstOrFail();

        $promoCodes = PromoCode::query()
            ->where('affiliate_id', $affiliate->id)
            ->get();

        return response()->json($promoCodes);
    }
}
