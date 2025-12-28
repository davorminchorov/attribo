<?php

namespace MerchantPortal\NeedsReviewQueue;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\CommissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MerchantPortalNeedsReviewOrderController extends Controller
{
    /**
     * List orders that need review for the current workspace.
     */
    public function index(): JsonResponse
    {
        $orders = Order::where('needs_review', true)
            ->latest()
            ->paginate();

        return response()->json($orders);
    }

    /**
     * Resolve a "Needs Review" flag for an order.
     */
    public function resolve(Request $request, Order $order, CommissionService $commissionService): JsonResponse
    {
        $validated = $request->validate([
            'recalculate_commission' => ['boolean'],
        ]);

        return DB::transaction(function () use ($order, $validated, $commissionService) {
            $order->needs_review = false;
            $order->save();

            $commission = null;
            if ($validated['recalculate_commission'] ?? false) {
                if ($order->attribution) {
                    $commission = $commissionService->recordCommissionForOrder($order, $order->attribution);
                }
            }

            return response()->json([
                'message' => 'Order review resolved.',
                'order' => $order,
                'commission' => $commission,
            ]);
        });
    }
}
