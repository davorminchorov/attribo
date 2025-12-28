<?php

namespace Integration\OrderIngestion;

use App\Bus\DispatchesDomainEvents;
use App\Database\TransactionManagerInterface;
use Integration\OrderRepositoryInterface;
use Integration\OrderTotals;

final readonly class IngestOrderHandler
{
    use DispatchesDomainEvents;

    public function __construct(
        private OrderRepositoryInterface $orderRepository,
        private TransactionManagerInterface $transactionManager,
    ) {}

    public function handle(IngestOrderCommand $command): IngestOrderResult
    {
        return $this->transactionManager->transaction(function () use ($command): IngestOrderResult {
            // 1. Idempotency check (handler responsibility - infrastructure)
            $existingEvent = $this->orderRepository->findByWorkspaceAndExternalEventId(
                $command->workspaceId,
                $command->eventId
            );

            if ($existingEvent) {
                return new IngestOrderResult(
                    order: $existingEvent,
                    isIdempotent: true
                );
            }

            // 2. Calculate totals (value object creation)
            $totals = OrderTotals::fromRaw(
                $command->subtotal->toDenars(),
                $command->discount->toDenars(),
                $command->tax->toDenars(),
                $command->shipping->toDenars(),
                $command->total->toDenars()
            );

            // 3. Find or create order (handler responsibility - infrastructure)
            $order = $this->orderRepository->firstOrNewByWorkspaceAndExternalId(
                $command->workspaceId,
                $command->externalId
            );

            // Set occurred_at for new orders only
            if (! $order->exists) {
                $order->occurred_at = $command->occurredAt;
            }

            // 4. Execute business logic (aggregate responsibility)
            $order->ingest(
                totals: $totals,
                externalEventId: $command->eventId,
                status: $command->status,
                promoCode: $command->promoCode
            );

            // 5. Dispatch events
            $this->dispatchEventsFor($order);

            return new IngestOrderResult(
                order: $order,
                isIdempotent: false
            );
        });
    }
}
