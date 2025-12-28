<?php

namespace Commission\Events;

use App\Bus\DomainEvent;
use DateTimeImmutable;

/**
 * Event dispatched when a commission entry has been recorded for an order.
 *
 * This event can trigger notifications, analytics, or other post-commission workflows.
 */
class CommissionRecorded extends DomainEvent
{
    /**
     * Create a new CommissionRecorded event.
     *
     * @param  int  $orderId  The order's ID
     * @param  int  $commissionId  The commission entry's ID
     * @param  int  $affiliateId  The affiliate's ID
     * @param  int  $amountDenars  The commission amount in denars
     * @param  DateTimeImmutable  $occurredAt  When the commission was recorded
     */
    public function __construct(
        public readonly int $orderId,
        public readonly int $commissionId,
        public readonly int $affiliateId,
        public readonly int $amountDenars,
        DateTimeImmutable $occurredAt
    ) {
        parent::__construct($orderId, $occurredAt);
    }
}
