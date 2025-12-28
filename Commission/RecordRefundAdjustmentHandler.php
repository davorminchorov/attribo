<?php

namespace Commission;

use Illuminate\Support\Facades\DB;
use Integration\Order;

class RecordRefundAdjustmentHandler
{
    public function handle(RecordRefundAdjustmentCommand $command): RecordRefundAdjustmentResult
    {
        return DB::transaction(function () use ($command): RecordRefundAdjustmentResult {
            $order = Order::withoutGlobalScopes()->findOrFail($command->orderId);

            // Find original earning entry
            $originalEarning = CommissionEntry::where('order_id', $order->id)
                ->where('type', 'earning')
                ->first();

            if (! $originalEarning) {
                return new RecordRefundAdjustmentResult(
                    adjustment: null
                );
            }

            // Calculate refund ratio
            $ratio = 0;
            if ($order->total_denars > 0) {
                $ratio = min(max($command->refundedDenars / $order->total_denars, 0), 1);
            } else {
                $order->markAsNeedsReview('zero_total');
            }

            // Calculate negative adjustment amount
            $adjustmentAmount = -(int) round($originalEarning->amount_denars * $ratio);

            // Create adjustment entry
            $adjustment = CommissionEntry::create([
                'workspace_id' => $order->workspace_id,
                'affiliate_id' => $originalEarning->affiliate_id,
                'order_id' => $order->id,
                'external_event_id' => $command->externalEventId,
                'type' => 'adjustment',
                'reason' => 'refund',
                'amount_denars' => $adjustmentAmount,
                'occurred_at' => now(),
                'rule_snapshot' => array_merge($originalEarning->rule_snapshot ?? [], [
                    'refunded_denars' => $command->refundedDenars,
                    'refund_ratio' => $ratio,
                ]),
            ]);

            return new RecordRefundAdjustmentResult(
                adjustment: $adjustment
            );
        });
    }
}
