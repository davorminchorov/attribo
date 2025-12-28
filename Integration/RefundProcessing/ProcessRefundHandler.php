<?php

namespace Integration\RefundProcessing;

use App\Bus\CommandBus;
use Commission\CommissionEntry;
use Commission\RecordRefundAdjustmentCommand;
use Illuminate\Support\Facades\DB;
use Integration\Money;
use Integration\Order;
use Integration\OrderStatus;

class ProcessRefundHandler
{
    public function __construct(
        private readonly CommandBus $commandBus
    ) {}

    public function handle(ProcessRefundCommand $command): ProcessRefundResult
    {
        return DB::transaction(function () use ($command): \Integration\RefundProcessing\ProcessRefundResult {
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

            // Update order status
            $totalMoney = Money::fromDenars($order->total_denars);
            $newStatus = $command->refundAmount->isGreaterThan($totalMoney) ||
                         $command->refundAmount->equals($totalMoney)
                ? OrderStatus::Refunded
                : OrderStatus::PartiallyRefunded;

            $order->update(['status' => $newStatus->value]);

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
