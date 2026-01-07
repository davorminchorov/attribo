<?php

namespace Attribution;

use App\Bus\EventDispatcherInterface;
use App\Database\TransactionManagerInterface;
use Integration\OrderRepositoryInterface;

final readonly class AttributeOrderHandler
{
    public function __construct(
        private OrderRepositoryInterface $orderRepository,
        private PromoCodeRepositoryInterface $promoCodeRepository,
        private OrderAttributionRepositoryInterface $attributionRepository,
        private TransactionManagerInterface $transactionManager,
        private EventDispatcherInterface $eventDispatcher,
    ) {}

    public function handle(AttributeOrderCommand $command): AttributeOrderResult
    {
        return $this->transactionManager->transaction(function () use ($command): AttributeOrderResult {
            // 1. Load aggregate
            $orderAggregate = $this->orderRepository->findById($command->orderId);

            // 2. Early return if cannot be attributed
            if (! $orderAggregate->canBeAttributed()) {
                return new AttributeOrderResult(
                    attribution: null,
                    wasAttributed: false
                );
            }

            // 3. Load promo code (handler responsibility - infrastructure)
            $promoCodeState = $this->promoCodeRepository->findActiveByCodeAndWorkspace(
                $orderAggregate->state->promoCodeText,
                $orderAggregate->state->workspaceId
            );

            if (! $promoCodeState) {
                return new AttributeOrderResult(
                    attribution: null,
                    wasAttributed: false
                );
            }

            // 4. Execute business logic (aggregate responsibility)
            $result = $orderAggregate->attributeToAffiliate(
                $promoCodeState,
                AttributionMethod::PromoCode
            );

            $updatedAggregate = $result['aggregate'];
            $attributionState = $result['attribution'];

            // 5. Persist changes
            if ($attributionState) {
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

                // 6. Dispatch events
                $this->eventDispatcher->dispatchMany($updatedAggregate->releaseEvents());

                return new AttributeOrderResult(
                    attribution: $savedAttribution,
                    wasAttributed: true
                );
            }

            return new AttributeOrderResult(
                attribution: null,
                wasAttributed: false
            );
        });
    }
}
