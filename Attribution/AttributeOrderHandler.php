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
            $aggregate = $this->orderRepository->findById($command->orderId);

            // 2. Early return if cannot be attributed
            if (! $aggregate->canBeAttributed()) {
                return new AttributeOrderResult(
                    attribution: null,
                    wasAttributed: false
                );
            }

            // 3. Load promo code (handler responsibility - infrastructure)
            $promoCode = $this->promoCodeRepository->findActiveByCodeAndWorkspace(
                $aggregate->state->promoCodeText,
                $aggregate->state->workspaceId
            );

            if (! $promoCode) {
                return new AttributeOrderResult(
                    attribution: null,
                    wasAttributed: false
                );
            }

            // 4. Execute business logic (aggregate responsibility)
            $result = $aggregate->attributeToAffiliate(
                $promoCode,
                AttributionMethod::PromoCode
            );

            $updatedAggregate = $result['aggregate'];
            $attributionState = $result['attribution'];

            if ($attributionState === null) {
                return new AttributeOrderResult(
                    attribution: null,
                    wasAttributed: false
                );
            }

            // 5. Save aggregate and attribution
            $this->orderRepository->save($updatedAggregate);
            $savedAttribution = $this->attributionRepository->save($attributionState);

            // 6. Dispatch events
            $this->eventDispatcher->dispatchMany($updatedAggregate->releaseEvents());

            return new AttributeOrderResult(
                attribution: $savedAttribution,
                wasAttributed: true
            );
        });
    }
}
