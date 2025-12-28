<?php

namespace Attribution\Events;

use App\Bus\DomainEvent;
use DateTimeImmutable;

/**
 * Event dispatched when an order has been attributed to an affiliate.
 *
 * This event triggers commission recording and other post-attribution workflows.
 */
class OrderAttributed extends DomainEvent
{
    /**
     * Create a new OrderAttributed event.
     *
     * @param  int  $orderId  The order's ID
     * @param  int  $attributionId  The attribution record's ID
     * @param  int  $affiliateId  The affiliate's ID
     * @param  string  $attributionMethod  The method used for attribution (e.g., 'promo_code')
     * @param  DateTimeImmutable  $occurredAt  When the attribution occurred
     */
    public function __construct(
        public readonly int $orderId,
        public readonly int $attributionId,
        public readonly int $affiliateId,
        public readonly string $attributionMethod,
        DateTimeImmutable $occurredAt
    ) {
        parent::__construct($orderId, $occurredAt);
    }
}
