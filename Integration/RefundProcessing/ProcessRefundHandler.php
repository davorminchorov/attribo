<?php

namespace Integration\RefundProcessing;

use App\Bus\EventDispatcherInterface;
use App\Database\TransactionManagerInterface;
use Commission\CommissionEntryRepositoryInterface;
use Integration\OrderRepositoryInterface;

final readonly class ProcessRefundHandler
{
    public function __construct(
        private OrderRepositoryInterface $orderRepository,
        private CommissionEntryRepositoryInterface $commissionEntryRepository,
        private TransactionManagerInterface $transactionManager,
        private EventDispatcherInterface $eventDispatcher,
    ) {}

    public function handle(ProcessRefundCommand $command): ProcessRefundResult
    {
        return $this->transactionManager->transaction(function () use ($command): ProcessRefundResult {
            // Find order
            $aggregate = $this->orderRepository->findByWorkspaceAndExternalId(
                $command->workspaceId,
                $command->orderExternalId
            );

            // Idempotency check
            $existingEvent = $this->commissionEntryRepository->findByWorkspaceAndExternalEventId(
                $command->workspaceId,
                $command->eventId
            );

            if ($existingEvent) {
                return new ProcessRefundResult(
                    orderState: $aggregate->state,
                    isIdempotent: true
                );
            }

            // Update order status using aggregate method
            $updatedAggregate = $aggregate->refund($command->refundAmount);

            // Save aggregate
            $this->orderRepository->save($updatedAggregate);

            // Dispatch domain events collected by the aggregate
            $this->eventDispatcher->dispatchMany($updatedAggregate->releaseEvents());

            return new ProcessRefundResult(
                orderState: $updatedAggregate->state,
                isIdempotent: false
            );
        });
    }
}
