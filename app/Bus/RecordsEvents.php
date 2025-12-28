<?php

namespace App\Bus;

/**
 * Trait for aggregates that record domain events.
 *
 * This trait allows aggregates to collect domain events during business operations
 * and release them for dispatching after the transaction commits.
 */
trait RecordsEvents
{
    /**
     * @var array<int, DomainEvent>
     */
    private array $recordedEvents = [];

    /**
     * Record a domain event for later dispatching.
     *
     * @param  DomainEvent  $event  The event to record
     */
    protected function recordEvent(DomainEvent $event): void
    {
        $this->recordedEvents[] = $event;
    }

    /**
     * Release and clear all recorded events.
     *
     * @return array<int, DomainEvent> The recorded events
     */
    public function releaseEvents(): array
    {
        $events = $this->recordedEvents;
        $this->recordedEvents = [];

        return $events;
    }

    /**
     * Clear all recorded events without releasing them.
     */
    public function clearEvents(): void
    {
        $this->recordedEvents = [];
    }
}
