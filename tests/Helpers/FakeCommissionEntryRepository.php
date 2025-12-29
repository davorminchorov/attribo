<?php

namespace Tests\Helpers;

use Commission\CommissionEntry;
use Commission\CommissionEntryRepositoryInterface;

final class FakeCommissionEntryRepository implements CommissionEntryRepositoryInterface
{
    /** @var array<CommissionEntry> */
    private array $entries = [];

    public function findEarningByOrderId(int $orderId): ?CommissionEntry
    {
        foreach ($this->entries as $entry) {
            if ($entry->order_id === $orderId && $entry->isEarning()) {
                return $entry;
            }
        }

        return null;
    }

    public function findByWorkspaceAndExternalEventId(int $workspaceId, string $externalEventId): ?CommissionEntry
    {
        foreach ($this->entries as $entry) {
            if ($entry->workspace_id === $workspaceId
                && $entry->external_event_id === $externalEventId) {
                return $entry;
            }
        }

        return null;
    }

    public function add(CommissionEntry $entry): void
    {
        $this->entries[] = $entry;
    }

    public function clear(): void
    {
        $this->entries = [];
    }
}
