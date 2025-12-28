<?php

namespace Integration;

final readonly class EloquentOrderRepository implements OrderRepositoryInterface
{
    public function findById(int $id): Order
    {
        return Order::query()->withoutGlobalScopes()()->findOrFail($id);
    }

    public function findByWorkspaceAndExternalEventId(int $workspaceId, string $externalEventId): ?Order
    {
        return Order::query()->withoutGlobalScopes()()
            ->where('workspace_id', $workspaceId)
            ->where('external_event_id', $externalEventId)
            ->first();
    }

    public function findByWorkspaceAndExternalId(int $workspaceId, string $externalId): ?Order
    {
        return Order::query()->withoutGlobalScopes()()
            ->where('workspace_id', $workspaceId)
            ->where('external_id', $externalId)
            ->firstOrFail();
    }

    public function firstOrNewByWorkspaceAndExternalId(int $workspaceId, string $externalId): Order
    {
        return Order::query()->withoutGlobalScopes()()->firstOrNew([
            'workspace_id' => $workspaceId,
            'external_id' => $externalId,
        ]);
    }

    public function save(Order $order): void
    {
        $order->save();
    }
}
