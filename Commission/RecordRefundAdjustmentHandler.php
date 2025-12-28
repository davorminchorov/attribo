<?php

namespace Commission;

use App\Bus\EventDispatcherInterface;
use App\Database\TransactionManagerInterface;
use Integration\OrderRepositoryInterface;

final readonly class RecordRefundAdjustmentHandler
{
    public function __construct(
        private OrderRepositoryInterface $orderRepository,
        private CommissionEntryRepositoryInterface $commissionEntryRepository,
        private TransactionManagerInterface $transactionManager,
        private EventDispatcherInterface $eventDispatcher,
    ) {}

    public function handle(RecordRefundAdjustmentCommand $command): RecordRefundAdjustmentResult
    {
        return $this->transactionManager->transaction(function () use ($command): RecordRefundAdjustmentResult {
            // 1. Load aggregates (handler responsibility - infrastructure)
            $order = $this->orderRepository->findById($command->orderId);

            $originalEarning = $this->commissionEntryRepository->findEarningByOrderId($order->id);

            if (! $originalEarning) {
                return new RecordRefundAdjustmentResult(
                    adjustment: null
                );
            }

            // 2. Check for zero total edge case
            if ($order->total_denars <= 0) {
                $order->markAsNeedsReview('zero_total');
                $this->eventDispatcher->dispatchMany($order->releaseEvents());

                return new RecordRefundAdjustmentResult(
                    adjustment: null
                );
            }

            // 3. Execute business logic (aggregate responsibility)
            $adjustment = $originalEarning->createRefundAdjustment(
                refundedDenars: $command->refundedDenars,
                orderTotalDenars: $order->total_denars,
                externalEventId: $command->externalEventId
            );

            // 4. Dispatch events from aggregates
            $this->eventDispatcher->dispatchMany($order->releaseEvents());
            $this->eventDispatcher->dispatchMany($originalEarning->releaseEvents());

            return new RecordRefundAdjustmentResult(
                adjustment: $adjustment
            );
        });
    }
}
