<?php

namespace Integration\PromoCodeValidation;

use App\Http\Controllers\Controller;
use App\Models\Workspace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use MerchantPortal\PromoCodeManagement\MerchantPortalPromoCode;

class IntegrationPromoCodeController extends Controller
{
    public function show(Request $request, string $code): JsonResponse
    {
        /** @var Workspace $workspace */
        $workspace = $request->attributes->get('workspace');

        $promoCode = MerchantPortalPromoCode::where('workspace_id', $workspace->id)
            ->where('code', $code)
            ->first();

        if (! $promoCode) {
            return response()->json([
                'valid' => false,
                'message' => 'Promo code not found.',
            ], 404);
        }

        return response()->json([
            'valid' => true,
            'code' => $promoCode->code,
            'affiliate_id' => $promoCode->affiliate_id,
        ]);
    }
}
