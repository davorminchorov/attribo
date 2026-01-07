<?php

namespace Integration\OrderIngestion;

use App\Bus\EventDispatcherInterface;
use App\Database\TransactionManagerInterface;
use Integration\OrderRepositoryInterface;
use Integration\OrderTotals;

final readonly class IngestOrderHandler
{
    public function __construct(
        private OrderRepositoryInterface $orderRepository,
        private TransactionManagerInterface $transactionManager,
        private EventDispatcherInterface $eventDispatcher,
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
                    orderState: $existingEvent->state,
                    isIdempotent: true
                );
            }

            // 2. Calculate totals (value object creation)
            $totals = OrderTotals::fromRaw(
                $command->subtotal->toMinorUnits(),
                $command->discount->toMinorUnits(),
                $command->tax->toMinorUnits(),
                $command->shipping->toMinorUnits(),
                $command->total->toMinorUnits(),
                $command->total->currency()
            );

            // 3. Find or create order (handler responsibility - infrastructure)
            $aggregate = $this->orderRepository->firstOrNewByWorkspaceAndExternalId(
                $command->workspaceId,
                $command->externalId
            );

            $isNew = $aggregate->state->id === 0;

            // 4. Execute business logic (aggregate responsibility)
            $updatedAggregate = $aggregate->ingest(
                totals: $totals,
                externalEventId: $command->eventId,
                status: $command->status,
                promoCode: $command->promoCode,
                occurredAt: $command->occurredAt,
                isNew: $isNew
            );

            // 5. Save aggregate
            $this->orderRepository->save($updatedAggregate);

            // 6. Dispatch events
            $this->eventDispatcher->dispatchMany($updatedAggregate->releaseEvents());

            return new IngestOrderResult(
                orderState: $updatedAggregate->state,
                isIdempotent: false
            );
        });
    }
}
