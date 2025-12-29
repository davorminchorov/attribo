<?php

namespace App\Bus;

use DateTimeImmutable;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Base class for all domain events.
 *
 * Domain events represent significant business occurrences in the system.
 * They are dispatched after database transactions commit to ensure consistency.
 */
abstract class DomainEvent implements ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new domain event instance.
     *
     * @param  int  $aggregateId  The ID of the aggregate that produced this event
     * @param  DateTimeImmutable  $occurredAt  When the event occurred
     */
    public function __construct(
        public readonly int $aggregateId,
        public readonly DateTimeImmutable $occurredAt
    ) {}
}
