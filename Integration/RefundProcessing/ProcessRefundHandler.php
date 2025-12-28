<?php

namespace Integration\RefundProcessing;

use App\Bus\DispatchesDomainEvents;
use Commission\CommissionEntry;
use Illuminate\Support\Facades\DB;
use Integration\Order;

final readonly class ProcessRefundHandler
{
    use DispatchesDomainEvents;

    public function handle(ProcessRefundCommand $command): ProcessRefundResult
    {
        return DB::transaction(function () use ($command): ProcessRefundResult {
            // Find order
            $order = Order::withoutGlobalScopes()
                ->where('workspace_id', $command->workspaceId)
                ->where('external_id', $command->orderExternalId)
                ->firstOrFail();

            // Idempotency check
            $existingEvent = CommissionEntry::withoutGlobalScopes()
                ->where('workspace_id', $command->workspaceId)
                ->where('external_event_id', $command->eventId)
                ->first();

            if ($existingEvent) {
                return new ProcessRefundResult(
                    order: $order,
                    isIdempotent: true
                );
            }

            // Update order status using aggregate method
            $order->refund($command->refundAmount);

            // Dispatch domain events collected by the aggregate
            $this->dispatchEventsFor($order);

            return new ProcessRefundResult(
                order: $order,
                isIdempotent: false
            );
        });
    }
}
