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
            $order = $this->orderRepository->findById($command->orderId);

            $existingCommission = $this->commissionEntryRepository->findEarningByOrderId($order->id);

            if ($existingCommission) {
                return new RecordCommissionResult(
                    commission: $existingCommission,
                    wasRecorded: false
                );
            }

            // 2. Load required aggregates (handler responsibility - infrastructure)
            $attribution = $this->attributionRepository->findById($command->attributionId);

            $contract = $this->contractRepository->findActiveByAffiliateAndDate(
                $attribution->affiliate_id,
                $order->occurred_at
            );

            if (! $contract) {
                // No contract - order will mark itself for review
                $order->markAsNeedsReview('no_contract');
                $this->eventDispatcher->dispatchMany($order->releaseEvents());

                return new RecordCommissionResult(
                    commission: null,
                    wasRecorded: false
                );
            }

            // 3. Execute business logic (aggregate responsibility)
            $externalEventId = $order->external_event_id
                ?? "manual:resolve:{$order->id}:".$this->clock->now()->getTimestamp();

            $commission = $order->recordCommission(
                contract: $contract,
                attribution: $attribution,
                externalEventId: $externalEventId
            );

            // 4. Dispatch events
            $this->eventDispatcher->dispatchMany($order->releaseEvents());

            return new RecordCommissionResult(
                commission: $commission,
                wasRecorded: $commission !== null
            );
        });
    }
}
