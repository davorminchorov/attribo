<?php

namespace App\Bus;

use Illuminate\Database\Eloquent\Model;

/**
 * Helper trait for handlers to dispatch domain events from aggregates.
 *
 * This trait provides a convenient method for releasing and dispatching
 * events that were collected by aggregates during business operations.
 */
trait DispatchesDomainEvents
{
    /**
     * Dispatch all domain events recorded by the aggregate.
     *
     * @param  Model  $aggregate  The aggregate to release events from
     */
    protected function dispatchEventsFor(Model $aggregate): void
    {
        if (! method_exists($aggregate, 'releaseEvents')) {
            return;
        }

        foreach ($aggregate->releaseEvents() as $event) {
            event($event);
        }
    }
}
