<?php

namespace Commission\Listeners;

use App\Bus\CommandBus;
use Commission\RecordRefundAdjustmentCommand;
use Illuminate\Contracts\Queue\ShouldQueue;
use Integration\Events\OrderRefunded;

/**
 * Listener that adjusts commission when an order is refunded.
 *
 * This listener is queued for async processing to avoid blocking refund processing.
 */
class AdjustCommissionOnRefund implements ShouldQueue
{
    /**
     * The queue this job should be pushed to.
     */
    public string $queue = 'commissions';

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * Create a new listener instance.
     */
    public function __construct(
        private readonly CommandBus $commandBus
    ) {}

    /**
     * Handle the OrderRefunded event.
     *
     * @param  OrderRefunded  $event  The order refunded event
     */
    public function handle(OrderRefunded $event): void
    {
        // Generate unique event ID for idempotency
        $eventId = "refund:{$event->orderId}:".$event->occurredAt->getTimestamp();

        // Dispatch refund adjustment command
        $this->commandBus->dispatch(
            new RecordRefundAdjustmentCommand(
                orderId: $event->orderId,
                refundedAmount: $event->refundAmount->toMinorUnits(),
                currency: $event->refundAmount->currency(),
                externalEventId: $eventId
            )
        );
    }
}
