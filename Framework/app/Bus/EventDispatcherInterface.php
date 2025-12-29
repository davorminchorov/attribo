<?php

namespace App\Bus;

interface EventDispatcherInterface
{
    /**
     * Dispatch a single event.
     *
     * @param  object  $event
     * @return void
     */
    public function dispatch(object $event): void;

    /**
     * Dispatch multiple events.
     *
     * @param  array  $events
     * @return void
     */
    public function dispatchMany(array $events): void;
}
