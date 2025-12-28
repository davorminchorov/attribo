<?php

namespace Attribution;

use App\Bus\DispatchesDomainEvents;
use Illuminate\Support\Facades\DB;
use Integration\OrderRepositoryInterface;

final readonly class AttributeOrderHandler
{
    use DispatchesDomainEvents;

    public function __construct(
        private OrderRepositoryInterface $orderRepository,
        private PromoCodeRepositoryInterface $promoCodeRepository,
    ) {}

    public function handle(AttributeOrderCommand $command): AttributeOrderResult
    {
        return DB::transaction(function () use ($command): AttributeOrderResult {
            // 1. Load aggregate
            $order = $this->orderRepository->findById($command->orderId);

            // 2. Early return if cannot be attributed
            if (! $order->canBeAttributed()) {
                return new AttributeOrderResult(
                    attribution: null,
                    wasAttributed: false
                );
            }

            // 3. Load promo code (handler responsibility - infrastructure)
            $promoCode = $this->promoCodeRepository->findActiveByCodeAndWorkspace(
                $order->promo_code_text,
                $order->workspace_id
            );

            if (! $promoCode) {
                return new AttributeOrderResult(
                    attribution: null,
                    wasAttributed: false
                );
            }

            // 4. Execute business logic (aggregate responsibility)
            $attribution = $order->attributeToAffiliate(
                $promoCode,
                AttributionMethod::PromoCode
            );

            // 5. Dispatch events
            $this->dispatchEventsFor($order);

            return new AttributeOrderResult(
                attribution: $attribution,
                wasAttributed: $attribution !== null
            );
        });
    }
}
