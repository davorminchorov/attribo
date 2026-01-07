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
            $aggregate = $this->orderRepository->findById($command->orderId);

            $existingCommission = $this->commissionEntryRepository->findEarningByOrderId($aggregate->state->id);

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
                \Carbon\Carbon::parse($aggregate->state->occurredAt)
            );

            // 3. Execute business logic (aggregate responsibility)
            $externalEventId = $this->prepareExternalEventId($aggregate->state);

            $result = $aggregate->recordCommission(
                contract: $contract,
                attribution: $attribution,
                externalEventId: $externalEventId
            );

            $updatedAggregate = $result['aggregate'];
            $commissionState = $result['commission'];

            // 4. Save aggregate and commission (if created)
            $this->orderRepository->save($updatedAggregate);

            $savedCommission = null;
            if ($commissionState) {
                $savedCommission = $this->commissionEntryRepository->save($commissionState);
            }

            // 5. Dispatch events
            $this->eventDispatcher->dispatchMany($updatedAggregate->releaseEvents());

            return new RecordCommissionResult(
                commission: $savedCommission,
                wasRecorded: $savedCommission !== null
            );
        });
    }

    private function prepareExternalEventId(\Integration\OrderState $orderState): string
    {
        return $orderState->externalEventId !== ''
            ? $orderState->externalEventId
            : "manual:resolve:{$orderState->id}:".$this->clock->now()->getTimestamp();
    }
}
