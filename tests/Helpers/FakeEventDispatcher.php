<?php

namespace Tests\Helpers;

use App\Bus\EventDispatcherInterface;

final class FakeEventDispatcher implements EventDispatcherInterface
{
    /** @var array<object> */
    private array $dispatchedEvents = [];

    public function dispatch(object $event): void
    {
        $this->dispatchedEvents[] = $event;
    }

    public function dispatchMany(array $events): void
    {
        foreach ($events as $event) {
            $this->dispatch($event);
        }
    }

    /**
     * @return array<object>
     */
    public function getDispatchedEvents(): array
    {
        return $this->dispatchedEvents;
    }

    public function hasDispatched(string $eventClass): bool
    {
        foreach ($this->dispatchedEvents as $event) {
            if ($event instanceof $eventClass) {
                return true;
            }
        }

        return false;
    }

    public function getDispatchedEvent(string $eventClass): ?object
    {
        foreach ($this->dispatchedEvents as $event) {
            if ($event instanceof $eventClass) {
                return $event;
            }
        }

        return null;
    }

    public function countDispatched(string $eventClass): int
    {
        $count = 0;
        foreach ($this->dispatchedEvents as $event) {
            if ($event instanceof $eventClass) {
                $count++;
            }
        }

        return $count;
    }

    public function clear(): void
    {
        $this->dispatchedEvents = [];
    }
}
