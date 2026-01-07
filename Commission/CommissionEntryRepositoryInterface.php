<?php

namespace Commission;

interface CommissionEntryRepositoryInterface
{
    public function findEarningByOrderId(int $orderId): ?CommissionEntryState;

    public function findByWorkspaceAndExternalEventId(int $workspaceId, string $externalEventId): ?CommissionEntryState;

    public function save(CommissionEntryState $state): CommissionEntryState;
}
