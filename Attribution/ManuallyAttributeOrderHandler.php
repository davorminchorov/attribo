<?php

namespace Attribution;

use App\Bus\EventDispatcherInterface;
use App\Database\TransactionManagerInterface;
use Integration\OrderRepositoryInterface;

final readonly class ManuallyAttributeOrderHandler
{
    public function __construct(
        private OrderRepositoryInterface $orderRepository,
        private OrderAttributionRepositoryInterface $attributionRepository,
        private TransactionManagerInterface $transactionManager,
        private EventDispatcherInterface $eventDispatcher,
    ) {}

    public function handle(ManuallyAttributeOrderCommand $command): ManuallyAttributeOrderResult
    {
        return $this->transactionManager->transaction(function () use ($command): ManuallyAttributeOrderResult {
            // 1. Load aggregate
            $orderAggregate = $this->orderRepository->findById($command->orderId);

            // 2. Delete existing attribution if any
            $this->attributionRepository->delete($orderAggregate->state->id);

            // 3. Execute business logic (aggregate responsibility)
            $result = $orderAggregate->manuallyAttributeToAffiliate(
                affiliateId: $command->affiliateId,
                promoCodeId: $command->promoCodeId,
                method: AttributionMethod::Manual
            );

            $updatedAggregate = $result['aggregate'];
            $attributionState = $result['attribution'];

            // 4. Persist changes
            // Save attribution first to get ID
            $savedAttribution = $this->attributionRepository->save($attributionState);

            // Record attribution event now that we have the ID
            $updatedAggregate = $updatedAggregate->withEvent(new \Attribution\Events\OrderAttributed(
                orderId: $updatedAggregate->state->id,
                attributionId: $savedAttribution->id,
                affiliateId: $savedAttribution->affiliateId,
                attributionMethod: $savedAttribution->attributionMethod->value,
                occurredAt: new \DateTimeImmutable
            ));

            // Save order with updated attribution status
            $this->orderRepository->save($updatedAggregate);

            // 5. Dispatch events
            $this->eventDispatcher->dispatchMany($updatedAggregate->releaseEvents());

            return new ManuallyAttributeOrderResult(
                attribution: $savedAttribution
            );
        });
    }
}
