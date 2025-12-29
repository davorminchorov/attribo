<?php

namespace Tests\Helpers;

use Commission\OrderRepositoryInterface;
use Integration\Order;

final class FakeCommissionOrderRepository implements OrderRepositoryInterface
{
    /** @var array<int, Order> */
    private array $orders = [];

    public function findById(int $id): Order
    {
        if (! isset($this->orders[$id])) {
            throw new \RuntimeException("Order with ID {$id} not found");
        }

        return $this->orders[$id];
    }

    public function add(Order $order): void
    {
        if ($order->id === null) {
            throw new \RuntimeException('Order must have an ID');
        }

        $this->orders[$order->id] = $order;
    }

    public function clear(): void
    {
        $this->orders = [];
    }
}
