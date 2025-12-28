<?php

namespace Commission;

use Integration\Order;

interface OrderRepositoryInterface
{
    public function findById(int $id): Order;
}
