<?php

namespace Integration\OrderIngestion;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Workspace;
use App\Services\AttributionService;
use App\Services\CommissionService;
use Illuminate\Http\JsonResponse;

class IntegrationOrderController extends Controller
{
    public function store(IntegrationStoreOrderRequest $request, AttributionService $attributionService, CommissionService $commissionService): JsonResponse
    {
        /** @var Workspace $workspace */
        $workspace = $request->attributes->get('workspace');

        $validated = $request->validated();

        // Idempotency check via event_id
        $existingEvent = Order::withoutGlobalScopes()
            ->where('workspace_id', $workspace->id)
            ->where('external_event_id', $validated['event_id'])
            ->first();

        if ($existingEvent) {
            return response()->json(['message' => 'Event already processed.'], 200);
        }

        // Totals consistency validation
        $calculatedTotal = $validated['subtotal'] - $validated['discount'] + $validated['tax'] + $validated['shipping'];
        $needsReview = $calculatedTotal !== $validated['total'];

        $order = Order::withoutGlobalScopes()->updateOrCreate(
            [
                'workspace_id' => $workspace->id,
                'external_id' => $validated['external_id'],
            ],
            [
                'external_event_id' => $validated['event_id'],
                'status' => $validated['status'],
                'promo_code_text' => $validated['promo_code'] ?? null,
                'subtotal_denars' => $validated['subtotal'],
                'discount_denars' => $validated['discount'],
                'tax_denars' => $validated['tax'],
                'shipping_denars' => $validated['shipping'],
                'total_denars' => $validated['total'],
                'occurred_at' => $validated['occurred_at'],
                'needs_review' => $needsReview,
            ]
        );

        $order->refresh();

        // Perform initial attribution attempt
        if ($order->attribution_status === 'unattributed' && $order->promo_code_text) {
            $attribution = $attributionService->attributeOrder($order);

            if ($attribution) {
                $commissionService->recordCommissionForOrder($order, $attribution);
            }
        }

        return response()->json([
            'message' => 'Order processed successfully.',
            'id' => $order->id,
            'needs_review' => $order->needs_review,
        ], 201);
    }
}
