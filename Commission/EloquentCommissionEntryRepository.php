<?php

namespace Commission;

final readonly class EloquentCommissionEntryRepository implements CommissionEntryRepositoryInterface
{
    public function findEarningByOrderId(int $orderId): ?CommissionEntryState
    {
        $eloquent = CommissionEntry::query()->where('order_id', $orderId)
            ->where('type', 'earning')
            ->first();

        if (!$eloquent) {
            return null;
        }

        return CommissionEntryState::fromEloquent($eloquent);
    }

    public function findByWorkspaceAndExternalEventId(int $workspaceId, string $externalEventId): ?CommissionEntryState
    {
        $eloquent = CommissionEntry::query()->withoutGlobalScopes()
            ->where('workspace_id', $workspaceId)
            ->where('external_event_id', $externalEventId)
            ->first();

        if (!$eloquent) {
            return null;
        }

        return CommissionEntryState::fromEloquent($eloquent);
    }

    public function save(CommissionEntryState $state): CommissionEntryState
    {
        $data = $state->toEloquentArray();

        if ($state->id) {
            // Update existing
            $eloquent = CommissionEntry::findOrFail($state->id);
            $eloquent->fill($data);
            $eloquent->save();
        } else {
            // Create new
            $eloquent = CommissionEntry::create($data);
        }

        // Return updated state with new ID if it was created
        if (!$state->id && $eloquent->id) {
            return new CommissionEntryState(
                id: $eloquent->id,
                workspaceId: $state->workspaceId,
                affiliateId: $state->affiliateId,
                orderId: $state->orderId,
                externalEventId: $state->externalEventId,
                type: $state->type,
                reason: $state->reason,
                amount: $state->amount,
                currency: $state->currency,
                occurredAt: $state->occurredAt,
                ruleSnapshot: $state->ruleSnapshot,
                createdAt: $eloquent->created_at,
                updatedAt: $eloquent->updated_at,
            );
        }

        return $state;
    }
}
