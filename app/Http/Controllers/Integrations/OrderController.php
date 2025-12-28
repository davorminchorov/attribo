<?php

namespace App\Http\Controllers\Integrations;

use App\Http\Controllers\Controller;
use App\Http\Requests\Integrations\RefundOrderRequest;
use App\Http\Requests\Integrations\StoreOrderRequest;
use App\Models\CommissionEntry;
use App\Models\Order;
use App\Models\Workspace;
use App\Services\AttributionService;
use App\Services\CommissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function store(StoreOrderRequest $request, AttributionService $attributionService, CommissionService $commissionService): JsonResponse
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

    public function refund(RefundOrderRequest $request, string $external_id, CommissionService $commissionService): JsonResponse
    {
        /** @var Workspace $workspace */
        $workspace = $request->attributes->get('workspace');

        $validated = $request->validated();

        $order = Order::withoutGlobalScopes()
            ->where('workspace_id', $workspace->id)
            ->where('external_id', $external_id)
            ->firstOrFail();

        // Idempotency check
        $existingEvent = CommissionEntry::withoutGlobalScopes()
            ->where('workspace_id', $workspace->id)
            ->where('external_event_id', $validated['event_id'])
            ->first();

        if ($existingEvent) {
            return response()->json(['message' => 'Refund event already processed.'], 200);
        }

        return DB::transaction(function () use ($order, $validated, $commissionService) {
            $order->update([
                'status' => $validated['amount'] >= $order->total_denars ? 'refunded' : 'partially_refunded',
            ]);

            // Create proportional negative adjustment entries
            $commissionService->recordAdjustmentForRefund($order, $validated['amount'], $validated['event_id']);

            return response()->json([
                'message' => 'Refund processed successfully.',
            ], 200);
        });
    }
}
