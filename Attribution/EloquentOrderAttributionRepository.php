<?php

namespace Attribution;

final readonly class EloquentOrderAttributionRepository implements OrderAttributionRepositoryInterface
{
    public function findById(int $id): OrderAttributionState
    {
        $eloquent = OrderAttribution::findOrFail($id);

        return OrderAttributionState::fromEloquent($eloquent);
    }

    public function save(OrderAttributionState $state): OrderAttributionState
    {
        $data = $state->toEloquentArray();

        if ($state->id) {
            // Update existing
            $eloquent = OrderAttribution::findOrFail($state->id);
            $eloquent->fill($data);
            $eloquent->save();
        } else {
            // Create new
            $eloquent = OrderAttribution::create($data);
        }

        // Return updated state with new ID if it was created
        if (!$state->id && $eloquent->id) {
            return new OrderAttributionState(
                id: $eloquent->id,
                orderId: $state->orderId,
                promoCodeId: $state->promoCodeId,
                affiliateId: $state->affiliateId,
                attributionMethod: $state->attributionMethod,
                attributedAt: $state->attributedAt,
                createdAt: $eloquent->created_at,
                updatedAt: $eloquent->updated_at,
            );
        }

        return $state;
    }

    public function delete(int $orderId): void
    {
        OrderAttribution::where('order_id', $orderId)->delete();
    }
}
