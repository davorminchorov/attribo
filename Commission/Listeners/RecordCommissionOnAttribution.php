<?php

namespace Commission\Listeners;

use App\Bus\CommandBus;
use Attribution\Events\OrderAttributed;
use Commission\RecordCommissionCommand;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Listener that records commission when an order is attributed to an affiliate.
 *
 * This listener is queued for async processing to avoid blocking attribution.
 */
class RecordCommissionOnAttribution implements ShouldQueue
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
     * Handle the OrderAttributed event.
     *
     * @param  OrderAttributed  $event  The order attributed event
     */
    public function handle(OrderAttributed $event): void
    {
        // Record commission for the attributed order
        $this->commandBus->dispatch(
            new RecordCommissionCommand(
                orderId: $event->orderId,
                attributionId: $event->attributionId
            )
        );
    }
}
