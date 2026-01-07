<?php

namespace Attribution;

interface OrderAttributionRepositoryInterface
{
    public function findById(int $id): OrderAttributionState;

    public function save(OrderAttributionState $state): OrderAttributionState;

    public function deleteByOrderId(int $orderId): void;
}
