<?php

namespace Integration\RefundProcessing;

use App\Bus\CommandBus;
use Commission\CommissionEntry;
use Commission\RecordRefundAdjustmentCommand;
use Illuminate\Support\Facades\DB;
use Integration\Order;

class ProcessRefundHandler
{
    public function __construct(
        private readonly CommandBus $commandBus
    ) {}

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

            // Record commission adjustment
            $this->commandBus->dispatch(
                new RecordRefundAdjustmentCommand(
                    $order->id,
                    $command->refundAmount->toDenars(),
                    $command->eventId
                )
            );

            return new ProcessRefundResult(
                order: $order,
                isIdempotent: false
            );
        });
    }
}
