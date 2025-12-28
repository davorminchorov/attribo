<?php

namespace Integration\Events;

use App\Bus\DomainEvent;
use DateTimeImmutable;
use Integration\Money;

/**
 * Event dispatched when an order has been refunded (fully or partially).
 *
 * This event triggers commission adjustments and other refund-related workflows.
 */
class OrderRefunded extends DomainEvent
{
    /**
     * Create a new OrderRefunded event.
     *
     * @param  int  $orderId  The order's ID
     * @param  Money  $refundAmount  The amount refunded
     * @param  string  $newStatus  The new order status ('refunded' or 'partially_refunded')
     * @param  DateTimeImmutable  $occurredAt  When the refund occurred
     */
    public function __construct(
        public readonly int $orderId,
        public readonly Money $refundAmount,
        public readonly string $newStatus,
        DateTimeImmutable $occurredAt
    ) {
        parent::__construct($orderId, $occurredAt);
    }
}
