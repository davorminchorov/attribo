<?php

namespace Integration\RefundProcessing;

use App\Http\Controllers\Controller;
use App\Models\Workspace;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Integration\CommissionEntry;
use Integration\CommissionService;
use Integration\Order;

class RefundController extends Controller
{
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
