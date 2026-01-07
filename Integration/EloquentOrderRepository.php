<?php

namespace Integration;

final readonly class EloquentOrderRepository implements OrderRepositoryInterface
{
    public function findById(int $id): OrderAggregate
    {
        $model = Order::query()->withoutGlobalScopes()->findOrFail($id);

        return $this->modelToAggregate($model);
    }

    public function findByWorkspaceAndExternalEventId(int $workspaceId, string $externalEventId): ?OrderAggregate
    {
        $model = Order::query()->withoutGlobalScopes()
            ->where('workspace_id', $workspaceId)
            ->where('external_event_id', $externalEventId)
            ->first();

        return $model ? $this->modelToAggregate($model) : null;
    }

    public function findByWorkspaceAndExternalId(int $workspaceId, string $externalId): ?OrderAggregate
    {
        $model = Order::query()->withoutGlobalScopes()
            ->where('workspace_id', $workspaceId)
            ->where('external_id', $externalId)
            ->first();

        return $model ? $this->modelToAggregate($model) : null;
    }

    public function firstOrNewByWorkspaceAndExternalId(int $workspaceId, string $externalId): OrderAggregate
    {
        $model = Order::query()->withoutGlobalScopes()->firstOrNew([
            'workspace_id' => $workspaceId,
            'external_id' => $externalId,
        ]);

        // For new models, set default values
        if (! $model->exists) {
            $model->id = 0; // Temporary ID, will be set after save
            $model->workspace_id = $workspaceId;
            $model->external_id = $externalId;
            $model->external_event_id = '';
            $model->status = OrderStatus::Pending->value;
            $model->needs_review = false;
            $model->promo_code_text = null;
            $model->attribution_status = AttributionStatus::Unattributed->value;
            $model->currency = \App\Shared\Currency::USD;
            $model->subtotal_amount = 0;
            $model->discount_amount = 0;
            $model->tax_amount = 0;
            $model->shipping_amount = 0;
            $model->total_amount = 0;
            $model->occurred_at = new \DateTimeImmutable;
        }

        return $this->modelToAggregate($model);
    }

    public function save(OrderAggregate $aggregate): void
    {
        $state = $aggregate->state;

        // Find existing model or create new one
        if ($state->id > 0) {
            $model = Order::query()->withoutGlobalScopes()->findOrFail($state->id);
        } else {
            $model = new Order;
        }

        // Map state to model
        $model->workspace_id = $state->workspaceId;
        $model->external_id = $state->externalId;
        $model->external_event_id = $state->externalEventId;
        $model->status = $state->status;
        $model->needs_review = $state->needsReview;
        $model->promo_code_text = $state->promoCodeText;
        $model->attribution_status = $state->attributionStatus;
        $model->currency = $state->currency;
        $model->subtotal_amount = $state->subtotalAmount;
        $model->discount_amount = $state->discountAmount;
        $model->tax_amount = $state->taxAmount;
        $model->shipping_amount = $state->shippingAmount;
        $model->total_amount = $state->totalAmount;
        $model->occurred_at = $state->occurredAt;

        $model->save();
    }

    private function modelToAggregate(Order $model): OrderAggregate
    {
        $state = new OrderState(
            id: $model->id,
            workspaceId: $model->workspace_id,
            externalId: $model->external_id,
            externalEventId: $model->external_event_id,
            status: $model->status,
            needsReview: $model->needs_review,
            promoCodeText: $model->promo_code_text,
            attributionStatus: $model->attribution_status,
            currency: $model->currency,
            subtotalAmount: $model->subtotal_amount,
            discountAmount: $model->discount_amount,
            taxAmount: $model->tax_amount,
            shippingAmount: $model->shipping_amount,
            totalAmount: $model->total_amount,
            occurredAt: $model->occurred_at,
        );

        return OrderAggregate::fromState($state);
    }
}
