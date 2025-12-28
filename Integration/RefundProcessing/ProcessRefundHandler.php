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
            $order = $this->orderRepository->findByWorkspaceAndExternalId(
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
                    order: $order,
                    isIdempotent: true
                );
            }

            // Update order status using aggregate method
            $order->refund($command->refundAmount);

            // Dispatch domain events collected by the aggregate
            $this->eventDispatcher->dispatchMany($order->releaseEvents());

            return new ProcessRefundResult(
                order: $order,
                isIdempotent: false
            );
        });
    }
}
