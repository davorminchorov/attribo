<?php

namespace MerchantPortal\UnattributedOrdersQueue;

use App\Http\Controllers\Controller;
use App\Models\Affiliate;
use App\Models\Order;
use App\Services\AttributionService;
use App\Services\CommissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use MerchantPortal\PromoCodeManagement\MerchantPortalPromoCode;

class MerchantPortalUnattributedOrderController extends Controller
{
    /**
     * List unattributed orders for the current workspace.
     */
    public function index(): JsonResponse
    {
        $orders = Order::where('attribution_status', 'unattributed')
            ->latest()
            ->paginate();

        return response()->json($orders);
    }

    /**
     * Manually resolve attribution for an order.
     */
    public function resolve(Request $request, Order $order, AttributionService $attributionService, CommissionService $commissionService): JsonResponse
    {
        $validated = $request->validate([
            'affiliate_id' => ['required', 'exists:affiliates,id'],
            'promo_code_id' => ['nullable', 'exists:promo_codes,id'],
        ]);

        // Ensure the affiliate and promo code belong to the same workspace as the order
        $affiliate = Affiliate::where('workspace_id', $order->workspace_id)
            ->findOrFail($validated['affiliate_id']);

        $promoCode = null;
        if ($validated['promo_code_id']) {
            $promoCode = MerchantPortalPromoCode::where('workspace_id', $order->workspace_id)
                ->where('affiliate_id', $affiliate->id)
                ->findOrFail($validated['promo_code_id']);
        }

        return DB::transaction(function () use ($order, $affiliate, $promoCode, $attributionService, $commissionService) {
            $attribution = $attributionService->manuallyAttributeOrder($order, $affiliate, $promoCode);

            $commission = $commissionService->recordCommissionForOrder($order, $attribution);

            return response()->json([
                'message' => 'Order attributed successfully.',
                'attribution' => $attribution,
                'commission' => $commission,
            ]);
        });
    }
}
