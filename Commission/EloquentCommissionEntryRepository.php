<?php

namespace Commission;

final readonly class EloquentCommissionEntryRepository implements CommissionEntryRepositoryInterface
{
    public function findEarningByOrderId(int $orderId): ?CommissionEntry
    {
        return CommissionEntry::query()->where('order_id', $orderId)
            ->where('type', 'earning')
            ->first();
    }

    public function findByWorkspaceAndExternalEventId(int $workspaceId, string $externalEventId): ?CommissionEntry
    {
        return CommissionEntry::query()->withoutGlobalScopes()()
            ->where('workspace_id', $workspaceId)
            ->where('external_event_id', $externalEventId)
            ->first();
    }
}
