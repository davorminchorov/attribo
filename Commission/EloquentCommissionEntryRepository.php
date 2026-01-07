<?php

namespace Commission;

final readonly class EloquentCommissionEntryRepository implements CommissionEntryRepositoryInterface
{
    public function findEarningByOrderId(int $orderId): ?CommissionEntryState
    {
        $model = CommissionEntry::query()->where('order_id', $orderId)
            ->where('type', 'earning')
            ->first();

        return $model ? $this->modelToState($model) : null;
    }

    public function findByWorkspaceAndExternalEventId(int $workspaceId, string $externalEventId): ?CommissionEntryState
    {
        $model = CommissionEntry::query()->withoutGlobalScopes()
            ->where('workspace_id', $workspaceId)
            ->where('external_event_id', $externalEventId)
            ->first();

        return $model ? $this->modelToState($model) : null;
    }

    public function save(CommissionEntryState $state): CommissionEntryState
    {
        if ($state->id > 0) {
            $model = CommissionEntry::findOrFail($state->id);
        } else {
            $model = new CommissionEntry;
        }

        $model->workspace_id = $state->workspaceId;
        $model->affiliate_id = $state->affiliateId;
        $model->order_id = $state->orderId;
        $model->external_event_id = $state->externalEventId;
        $model->type = $state->type;
        $model->reason = $state->reason;
        $model->amount = $state->amount;
        $model->currency = $state->currency;
        $model->occurred_at = $state->occurredAt;
        $model->rule_snapshot = $state->ruleSnapshot;

        $model->save();

        return $this->modelToState($model);
    }

    private function modelToState(CommissionEntry $model): CommissionEntryState
    {
        return new CommissionEntryState(
            id: $model->id,
            workspaceId: $model->workspace_id,
            affiliateId: $model->affiliate_id,
            orderId: $model->order_id,
            externalEventId: $model->external_event_id,
            type: $model->type,
            reason: $model->reason,
            amount: $model->amount,
            currency: $model->currency,
            occurredAt: $model->occurred_at,
            ruleSnapshot: $model->rule_snapshot,
        );
    }
}
