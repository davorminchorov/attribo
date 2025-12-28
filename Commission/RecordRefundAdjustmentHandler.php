<?php

namespace Commission;

use App\Bus\DispatchesDomainEvents;
use Illuminate\Support\Facades\DB;
use Integration\Order;

final readonly class RecordRefundAdjustmentHandler
{
    use DispatchesDomainEvents;

    public function handle(RecordRefundAdjustmentCommand $command): RecordRefundAdjustmentResult
    {
        return DB::transaction(function () use ($command): RecordRefundAdjustmentResult {
            // 1. Load aggregates (handler responsibility - infrastructure)
            $order = Order::withoutGlobalScopes()->findOrFail($command->orderId);

            $originalEarning = CommissionEntry::where('order_id', $order->id)
                ->where('type', 'earning')
                ->first();

            if (! $originalEarning) {
                return new RecordRefundAdjustmentResult(
                    adjustment: null
                );
            }

            // 2. Check for zero total edge case
            if ($order->total_denars <= 0) {
                $order->markAsNeedsReview('zero_total');
                $this->dispatchEventsFor($order);

                return new RecordRefundAdjustmentResult(
                    adjustment: null
                );
            }

            // 3. Execute business logic (aggregate responsibility)
            $adjustment = $originalEarning->createRefundAdjustment(
                refundedDenars: $command->refundedDenars,
                orderTotalDenars: $order->total_denars,
                externalEventId: $command->externalEventId
            );

            // 4. Dispatch events from aggregates
            $this->dispatchEventsFor($order);
            $this->dispatchEventsFor($originalEarning);

            return new RecordRefundAdjustmentResult(
                adjustment: $adjustment
            );
        });
    }
}
