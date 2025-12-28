<?php

namespace Attribution;

use App\Bus\EventDispatcherInterface;
use App\Database\TransactionManagerInterface;
use Integration\OrderRepositoryInterface;

final readonly class ManuallyAttributeOrderHandler
{
    public function __construct(
        private OrderRepositoryInterface $orderRepository,
        private TransactionManagerInterface $transactionManager,
        private EventDispatcherInterface $eventDispatcher,
    ) {}

    public function handle(ManuallyAttributeOrderCommand $command): ManuallyAttributeOrderResult
    {
        return $this->transactionManager->transaction(function () use ($command): ManuallyAttributeOrderResult {
            // 1. Load aggregate
            $order = $this->orderRepository->findById($command->orderId);

            // 2. Execute business logic (aggregate responsibility)
            $attribution = $order->manuallyAttributeToAffiliate(
                affiliateId: $command->affiliateId,
                promoCodeId: $command->promoCodeId,
                method: AttributionMethod::Manual
            );

            // 3. Dispatch events
            $this->eventDispatcher->dispatchMany($order->releaseEvents());

            return new ManuallyAttributeOrderResult(
                attribution: $attribution
            );
        });
    }
}
