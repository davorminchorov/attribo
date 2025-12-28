<?php

namespace Integration\Events;

use App\Bus\DomainEvent;
use DateTimeImmutable;
use Integration\Money;

/**
 * Event dispatched when an order has been successfully ingested from an external system.
 *
 * This event triggers attribution attempts and downstream processing.
 */
class OrderIngested extends DomainEvent
{
    /**
     * Create a new OrderIngested event.
     *
     * @param  int  $orderId  The order's ID
     * @param  string  $externalId  The external system's order ID
     * @param  string|null  $promoCode  The promo code used (if any)
     * @param  Money  $total  The order total
     * @param  DateTimeImmutable  $occurredAt  When the order was ingested
     */
    public function __construct(
        public readonly int $orderId,
        public readonly string $externalId,
        public readonly ?string $promoCode,
        public readonly Money $total,
        DateTimeImmutable $occurredAt
    ) {
        parent::__construct($orderId, $occurredAt);
    }
}
