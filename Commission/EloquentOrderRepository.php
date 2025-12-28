<?php

namespace Commission;

use Integration\Order;

final readonly class EloquentOrderRepository implements OrderRepositoryInterface
{
    public function findById(int $id): Order
    {
        return Order::withoutGlobalScopes()->findOrFail($id);
    }
}
