<?php

namespace Commission;

use App\Bus\EventDispatcherInterface;
use App\Database\TransactionManagerInterface;
use App\Time\ClockInterface;
use Attribution\OrderAttributionRepositoryInterface;

final readonly class RecordCommissionHandler
{
    public function __construct(
        private OrderRepositoryInterface $orderRepository,
        private CommissionEntryRepositoryInterface $commissionEntryRepository,
        private OrderAttributionRepositoryInterface $attributionRepository,
        private AffiliateContractRepositoryInterface $contractRepository,
        private TransactionManagerInterface $transactionManager,
        private EventDispatcherInterface $eventDispatcher,
        private ClockInterface $clock,
    ) {}

    public function handle(RecordCommissionCommand $command): RecordCommissionResult
    {
        return $this->transactionManager->transaction(function () use ($command): RecordCommissionResult {
            // 1. Idempotency check (handler responsibility - infrastructure)
            $orderAggregate = $this->orderRepository->findById($command->orderId);

            $existingCommission = $this->commissionEntryRepository->findEarningByOrderId($orderAggregate->state->id);

            if ($existingCommission) {
                return new RecordCommissionResult(
                    commission: $existingCommission,
                    wasRecorded: false
                );
            }

            // 2. Load required aggregates (handler responsibility - infrastructure)
            $attribution = $this->attributionRepository->findById($command->attributionId);

            $contract = $this->contractRepository->findActiveByAffiliateAndDate(
                $attribution->affiliateId,
                $orderAggregate->state->occurredAt
            );

            // 3. Execute business logic (aggregate responsibility)
            $externalEventId = $this->prepareExternalEventId($orderAggregate);

            $result = $orderAggregate->recordCommission(
                contract: $contract,
                attribution: $attribution,
                externalEventId: $externalEventId
            );

            $updatedAggregate = $result['aggregate'];
            $commissionState = $result['commission'];

            // 4. Persist changes if commission was recorded
            if ($commissionState) {
                // Save commission first to get ID
                $savedCommission = $this->commissionEntryRepository->save($commissionState);

                // Record commission event now that we have the ID
                $updatedAggregate = $updatedAggregate->withEvent(new \Commission\Events\CommissionRecorded(
                    orderId: $updatedAggregate->state->id,
                    commissionId: $savedCommission->id,
                    affiliateId: $savedCommission->affiliateId,
                    amountMinorUnits: $savedCommission->amount,
                    currency: $savedCommission->currency->value,
                    occurredAt: new \DateTimeImmutable
                ));

                // Save order if it was marked for review
                $this->orderRepository->save($updatedAggregate);

                // 5. Dispatch events
                $this->eventDispatcher->dispatchMany($updatedAggregate->releaseEvents());

                return new RecordCommissionResult(
                    commission: $savedCommission,
                    wasRecorded: true
                );
            }

            // Order was marked for review, save it
            $this->orderRepository->save($updatedAggregate);

            // Dispatch events (like OrderMarkedForReview)
            $this->eventDispatcher->dispatchMany($updatedAggregate->releaseEvents());

            return new RecordCommissionResult(
                commission: null,
                wasRecorded: false
            );
        });
    }

    private function prepareExternalEventId(\Integration\OrderAggregate $orderAggregate): string
    {
        return $orderAggregate->state->externalEventId
            ?? "manual:resolve:{$orderAggregate->state->id}:".$this->clock->now()->getTimestamp();
    }
}
