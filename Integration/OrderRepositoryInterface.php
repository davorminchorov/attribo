<?php

namespace Integration;

interface OrderRepositoryInterface
{
    public function findById(int $id): OrderAggregate;

    public function findByWorkspaceAndExternalEventId(int $workspaceId, string $externalEventId): ?OrderAggregate;

    public function findByWorkspaceAndExternalId(int $workspaceId, string $externalId): ?OrderAggregate;

    public function firstOrNewByWorkspaceAndExternalId(int $workspaceId, string $externalId): OrderAggregate;

    public function save(OrderAggregate $aggregate): OrderAggregate;
}
