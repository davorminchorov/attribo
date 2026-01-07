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
            $aggregate = $this->orderRepository->findById($command->orderId);

            $originalEarning = $this->commissionEntryRepository->findEarningByOrderId($aggregate->state->id);

            if (! $originalEarning) {
                return new RecordRefundAdjustmentResult(
                    adjustment: null
                );
            }

            // 2. Execute business logic (aggregate responsibility)
            $result = $aggregate->recordRefundAdjustment(
                originalEarning: $originalEarning,
                refundedAmount: $command->refundedAmount,
                externalEventId: $command->externalEventId
            );

            $updatedAggregate = $result['aggregate'];
            $adjustmentState = $result['adjustment'];

            // 3. Save aggregate and adjustment (if created)
            $this->orderRepository->save($updatedAggregate);

            $savedAdjustment = null;
            if ($adjustmentState) {
                $savedAdjustment = $this->commissionEntryRepository->save($adjustmentState);
            }

            // 4. Dispatch events from aggregates
            $this->eventDispatcher->dispatchMany($updatedAggregate->releaseEvents());

            return new RecordRefundAdjustmentResult(
                adjustment: $savedAdjustment
            );
        });
    }
}
