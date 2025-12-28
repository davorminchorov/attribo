<?php

namespace Integration\OrderIngestion;

use App\Bus\CommandBus;
use Attribution\AttributeOrderCommand;
use Commission\RecordCommissionCommand;
use Illuminate\Support\Facades\DB;
use Integration\Order;
use Integration\OrderTotals;

class IngestOrderHandler
{
    public function __construct(
        private readonly CommandBus $commandBus
    ) {}

    public function handle(IngestOrderCommand $command): IngestOrderResult
    {
        return DB::transaction(function () use ($command): \Integration\OrderIngestion\IngestOrderResult {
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

            // Attempt attribution if unattributed
            if ($order->attribution_status === 'unattributed' && $command->promoCode) {
                $attributeResult = $this->commandBus->dispatch(
                    new AttributeOrderCommand($order->id)
                );

                if ($attributeResult->wasAttributed && $attributeResult->attribution) {
                    $this->commandBus->dispatch(
                        new RecordCommissionCommand($order->id, $attributeResult->attribution->id)
                    );
                }
            }

            return new IngestOrderResult(
                order: $order,
                isIdempotent: false
            );
        });
    }
}
