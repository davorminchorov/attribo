<?php

namespace Attribution;

use App\Bus\DispatchesDomainEvents;
use App\Database\TransactionManagerInterface;
use Integration\OrderRepositoryInterface;

final readonly class ManuallyAttributeOrderHandler
{
    use DispatchesDomainEvents;

    public function __construct(
        private OrderRepositoryInterface $orderRepository,
        private TransactionManagerInterface $transactionManager,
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
            $this->dispatchEventsFor($order);

            return new ManuallyAttributeOrderResult(
                attribution: $attribution
            );
        });
    }
}
