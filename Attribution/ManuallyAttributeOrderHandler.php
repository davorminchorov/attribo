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
            $aggregate = $this->orderRepository->findById($command->orderId);

            // 2. Delete existing attribution
            $this->attributionRepository->deleteByOrderId($aggregate->state->id);

            // 3. Execute business logic (aggregate responsibility)
            $result = $aggregate->manuallyAttributeToAffiliate(
                affiliateId: $command->affiliateId,
                promoCodeId: $command->promoCodeId,
                method: AttributionMethod::Manual
            );

            $updatedAggregate = $result['aggregate'];
            $attributionState = $result['attribution'];

            // 4. Save aggregate and attribution
            $this->orderRepository->save($updatedAggregate);
            $savedAttribution = $this->attributionRepository->save($attributionState);

            // 5. Dispatch events
            $this->eventDispatcher->dispatchMany($updatedAggregate->releaseEvents());

            return new ManuallyAttributeOrderResult(
                attribution: $savedAttribution
            );
        });
    }
}
