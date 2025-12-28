<?php

namespace App\Http\Controllers\Integrations;

use App\Http\Controllers\Controller;
use App\Http\Requests\Integrations\RefundOrderRequest;
use App\Http\Requests\Integrations\StoreOrderRequest;
use App\Models\CommissionEntry;
use App\Models\Order;
use App\Models\Workspace;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function store(StoreOrderRequest $request): JsonResponse
    {
        /** @var Workspace $workspace */
        $workspace = $request->attributes->get('workspace');

        $validated = $request->validated();

        // Idempotency check via event_id
        $existingEvent = Order::where('workspace_id', $workspace->id)
            ->where('external_event_id', $validated['event_id'])
            ->first();

        if ($existingEvent) {
            return response()->json(['message' => 'Event already processed.'], 200);
        }

        // Totals consistency validation
        $calculatedTotal = $validated['subtotal'] - $validated['discount'] + $validated['tax'] + $validated['shipping'];
        $needsReview = $calculatedTotal !== $validated['total'];

        $order = Order::updateOrCreate(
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

        // Perform initial attribution attempt (placeholder for Milestone 4)
        if ($order->attribution_status === 'unattributed' && $order->promo_code_text) {
            // Milestone 4: Add attribution logic here
        }

        return response()->json([
            'message' => 'Order processed successfully.',
            'id' => $order->id,
            'needs_review' => $order->needs_review,
        ], 201);
    }

    public function refund(RefundOrderRequest $request, string $external_id): JsonResponse
    {
        /** @var Workspace $workspace */
        $workspace = $request->attributes->get('workspace');

        $validated = $request->validated();

        $order = Order::where('workspace_id', $workspace->id)
            ->where('external_id', $external_id)
            ->firstOrFail();

        // Idempotency check
        $existingEvent = CommissionEntry::where('workspace_id', $workspace->id)
            ->where('external_event_id', $validated['event_id'])
            ->first();

        if ($existingEvent) {
            return response()->json(['message' => 'Refund event already processed.'], 200);
        }

        return DB::transaction(function () use ($order) {
            $order->update([
                'status' => 'refunded', // Simple status update for now
            ]);

            // Milestone 4: If order is attributed, create proportional negative adjustment entries
            // For now, we just acknowledge the refund.
            // If we have an attribution, we would calculate the negative commission.

            return response()->json([
                'message' => 'Refund processed successfully.',
            ], 200);
        });
    }
}
