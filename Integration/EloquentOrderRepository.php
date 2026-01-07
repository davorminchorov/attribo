<?php

namespace Integration;

final readonly class EloquentOrderRepository implements OrderRepositoryInterface
{
    public function findById(int $id): OrderAggregate
    {
        $eloquent = Order::query()->withoutGlobalScopes()->findOrFail($id);
        $state = OrderState::fromEloquent($eloquent);

        return OrderAggregate::fromState($state);
    }

    public function findByWorkspaceAndExternalEventId(int $workspaceId, string $externalEventId): ?OrderAggregate
    {
        $eloquent = Order::query()->withoutGlobalScopes()
            ->where('workspace_id', $workspaceId)
            ->where('external_event_id', $externalEventId)
            ->first();

        if (!$eloquent) {
            return null;
        }

        $state = OrderState::fromEloquent($eloquent);

        return OrderAggregate::fromState($state);
    }

    public function findByWorkspaceAndExternalId(int $workspaceId, string $externalId): ?OrderAggregate
    {
        $eloquent = Order::query()->withoutGlobalScopes()
            ->where('workspace_id', $workspaceId)
            ->where('external_id', $externalId)
            ->firstOrFail();

        $state = OrderState::fromEloquent($eloquent);

        return OrderAggregate::fromState($state);
    }

    public function firstOrNewByWorkspaceAndExternalId(int $workspaceId, string $externalId): OrderAggregate
    {
        $eloquent = Order::query()->withoutGlobalScopes()->firstOrNew([
            'workspace_id' => $workspaceId,
            'external_id' => $externalId,
        ]);

        if ($eloquent->exists) {
            $state = OrderState::fromEloquent($eloquent);
        } else {
            // For new orders, create a minimal state
            $state = new OrderState(
                id: null,
                workspaceId: $workspaceId,
                externalId: $externalId,
                externalEventId: null,
                status: OrderStatus::Pending,
                needsReview: false,
                promoCodeText: null,
                attributionStatus: AttributionStatus::Unattributed,
                totals: OrderTotals::fromRaw(0, 0, 0, 0, 0, \App\Shared\Currency::MKD),
                occurredAt: new \DateTimeImmutable,
            );
        }

        return OrderAggregate::fromState($state);
    }

    public function save(OrderAggregate $aggregate): OrderAggregate
    {
        $data = $aggregate->state->toEloquentArray();

        if ($aggregate->state->id) {
            // Update existing
            $eloquent = Order::query()->withoutGlobalScopes()->findOrFail($aggregate->state->id);
            $eloquent->fill($data);
            $eloquent->save();
        } else {
            // Create new
            $eloquent = Order::query()->create($data);
        }

        // Return updated aggregate with new ID if it was created
        if (!$aggregate->state->id && $eloquent->id) {
            $newState = new OrderState(
                id: $eloquent->id,
                workspaceId: $aggregate->state->workspaceId,
                externalId: $aggregate->state->externalId,
                externalEventId: $aggregate->state->externalEventId,
                status: $aggregate->state->status,
                needsReview: $aggregate->state->needsReview,
                promoCodeText: $aggregate->state->promoCodeText,
                attributionStatus: $aggregate->state->attributionStatus,
                totals: $aggregate->state->totals,
                occurredAt: $aggregate->state->occurredAt,
                createdAt: $eloquent->created_at,
                updatedAt: $eloquent->updated_at,
            );

            return new OrderAggregate(
                state: $newState,
                recordedEvents: $aggregate->recordedEvents
            );
        }

        return $aggregate;
    }
}
