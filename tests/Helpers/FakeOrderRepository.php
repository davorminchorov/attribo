<?php

namespace Tests\Helpers;

use Integration\Order;
use Integration\OrderRepositoryInterface;

final class FakeOrderRepository implements OrderRepositoryInterface
{
    /** @var array<int, Order> */
    private array $orders = [];

    private int $nextId = 1;

    /** @var array<string, Order> */
    private array $ordersByExternalEventId = [];

    /** @var array<string, Order> */
    private array $ordersByExternalId = [];

    public function findById(int $id): Order
    {
        if (! isset($this->orders[$id])) {
            throw new \RuntimeException("Order with ID {$id} not found");
        }

        return $this->orders[$id];
    }

    public function findByWorkspaceAndExternalEventId(int $workspaceId, string $externalEventId): ?Order
    {
        $key = "{$workspaceId}:{$externalEventId}";

        return $this->ordersByExternalEventId[$key] ?? null;
    }

    public function findByWorkspaceAndExternalId(int $workspaceId, string $externalId): ?Order
    {
        $key = "{$workspaceId}:{$externalId}";

        return $this->ordersByExternalId[$key] ?? null;
    }

    public function firstOrNewByWorkspaceAndExternalId(int $workspaceId, string $externalId): Order
    {
        $existing = $this->findByWorkspaceAndExternalId($workspaceId, $externalId);

        if ($existing) {
            return $existing;
        }

        return Order::factory()->make([
            'id' => null,
            'workspace_id' => $workspaceId,
            'external_id' => $externalId,
        ]);
    }

    public function save(Order $order): void
    {
        if ($order->id === null) {
            $order->id = $this->nextId++;
        }

        $this->orders[$order->id] = $order;

        if ($order->external_event_id) {
            $eventKey = "{$order->workspace_id}:{$order->external_event_id}";
            $this->ordersByExternalEventId[$eventKey] = $order;
        }

        $externalKey = "{$order->workspace_id}:{$order->external_id}";
        $this->ordersByExternalId[$externalKey] = $order;
    }

    public function add(Order $order): void
    {
        $this->save($order);
    }

    public function clear(): void
    {
        $this->orders = [];
        $this->ordersByExternalEventId = [];
        $this->ordersByExternalId = [];
        $this->nextId = 1;
    }
}
