<?php

namespace Commission;

interface CommissionEntryRepositoryInterface
{
    public function findEarningByOrderId(int $orderId): ?CommissionEntry;

    public function findByWorkspaceAndExternalEventId(int $workspaceId, string $externalEventId): ?CommissionEntry;
}
