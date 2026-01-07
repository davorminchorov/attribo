<?php

namespace Attribution;

final readonly class EloquentOrderAttributionRepository implements OrderAttributionRepositoryInterface
{
    public function findById(int $id): OrderAttributionState
    {
        $model = OrderAttribution::findOrFail($id);

        return new OrderAttributionState(
            id: $model->id,
            orderId: $model->order_id,
            promoCodeId: $model->promo_code_id,
            affiliateId: $model->affiliate_id,
            attributionMethod: $model->attribution_method,
            attributedAt: $model->attributed_at,
        );
    }

    public function save(OrderAttributionState $state): OrderAttributionState
    {
        if ($state->id > 0) {
            $model = OrderAttribution::findOrFail($state->id);
        } else {
            $model = new OrderAttribution;
        }

        $model->order_id = $state->orderId;
        $model->promo_code_id = $state->promoCodeId;
        $model->affiliate_id = $state->affiliateId;
        $model->attribution_method = $state->attributionMethod;
        $model->attributed_at = $state->attributedAt;

        $model->save();

        return new OrderAttributionState(
            id: $model->id,
            orderId: $model->order_id,
            promoCodeId: $model->promo_code_id,
            affiliateId: $model->affiliate_id,
            attributionMethod: $model->attribution_method,
            attributedAt: $model->attributed_at,
        );
    }

    public function deleteByOrderId(int $orderId): void
    {
        OrderAttribution::where('order_id', $orderId)->delete();
    }
}
