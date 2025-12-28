<?php

namespace Attribution\Listeners;

use App\Bus\CommandBus;
use Attribution\AttributeOrderCommand;
use Illuminate\Contracts\Queue\ShouldQueue;
use Integration\Events\OrderIngested;

/**
 * Listener that attempts to attribute orders when they are ingested.
 *
 * This listener is queued for async processing to avoid blocking the order ingestion.
 */
class AttributeOrderOnIngestion implements ShouldQueue
{
    /**
     * The queue this job should be pushed to.
     */
    public string $queue = 'attribution';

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
     * Handle the OrderIngested event.
     *
     * @param  OrderIngested  $event  The order ingested event
     */
    public function handle(OrderIngested $event): void
    {
        // Only process if order has a promo code
        if (! $event->promoCode) {
            return;
        }

        // Dispatch attribution command
        $this->commandBus->dispatch(
            new AttributeOrderCommand($event->orderId)
        );
    }
}
