<?php

namespace Integration;

interface OrderRepositoryInterface
{
    public function findById(int $id): Order;

    public function findByWorkspaceAndExternalEventId(int $workspaceId, string $externalEventId): ?Order;

    public function findByWorkspaceAndExternalId(int $workspaceId, string $externalId): ?Order;

    public function firstOrNewByWorkspaceAndExternalId(int $workspaceId, string $externalId): Order;

    public function save(Order $order): void;
}
