<?php

namespace Integration\OrderIngestion;

use Illuminate\Support\Facades\DB;
use Integration\Events\OrderIngested;
use Integration\Money;
use Integration\Order;
use Integration\OrderTotals;

class IngestOrderHandler
{
    public function handle(IngestOrderCommand $command): IngestOrderResult
    {
        return DB::transaction(function () use ($command): IngestOrderResult {
            // Idempotency check
            $existingEvent = Order::withoutGlobalScopes()
                ->where('workspace_id', $command->workspaceId)
                ->where('external_event_id', $command->eventId)
                ->first();

            if ($existingEvent) {
                return new IngestOrderResult(
                    order: $existingEvent,
                    isIdempotent: true
                );
            }

            // Calculate totals and check for review
            $totals = OrderTotals::fromRaw(
                $command->subtotal->toDenars(),
                $command->discount->toDenars(),
                $command->tax->toDenars(),
                $command->shipping->toDenars(),
                $command->total->toDenars()
            );

            // Create order
            $order = Order::withoutGlobalScopes()->updateOrCreate(
                [
                    'workspace_id' => $command->workspaceId,
                    'external_id' => $command->externalId,
                ],
                [
                    'external_event_id' => $command->eventId,
                    'status' => $command->status->value,
                    'promo_code_text' => $command->promoCode,
                    'subtotal_denars' => $totals->subtotal->toDenars(),
                    'discount_denars' => $totals->discount->toDenars(),
                    'tax_denars' => $totals->tax->toDenars(),
                    'shipping_denars' => $totals->shipping->toDenars(),
                    'total_denars' => $totals->total->toDenars(),
                    'occurred_at' => $command->occurredAt,
                    'needs_review' => $totals->needsReview(),
                ]
            );

            $order->refresh();

            // Dispatch event if order can be attributed
            if ($order->canBeAttributed()) {
                event(new OrderIngested(
                    orderId: $order->id,
                    externalId: $order->external_id,
                    promoCode: $order->promo_code_text,
                    total: Money::fromDenars($order->total_denars),
                    occurredAt: new \DateTimeImmutable()
                ));
            }

            return new IngestOrderResult(
                order: $order,
                isIdempotent: false
            );
        });
    }
}
