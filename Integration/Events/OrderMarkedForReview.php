<?php

namespace Integration\Events;

use App\Bus\DomainEvent;
use DateTimeImmutable;

/**
 * Event dispatched when an order has been marked as needing manual review.
 *
 * This can trigger notifications to merchants about orders requiring attention.
 */
class OrderMarkedForReview extends DomainEvent
{
    /**
     * Create a new OrderMarkedForReview event.
     *
     * @param  int  $orderId  The order's ID
     * @param  string  $reason  The reason for review (e.g., 'no_contract', 'zero_total', 'totals_mismatch')
     * @param  DateTimeImmutable  $occurredAt  When the order was marked for review
     */
    public function __construct(
        public readonly int $orderId,
        public readonly string $reason,
        DateTimeImmutable $occurredAt
    ) {
        parent::__construct($orderId, $occurredAt);
    }
}
