<?php

namespace Attribution;

use App\Bus\DispatchesDomainEvents;
use Illuminate\Support\Facades\DB;
use Integration\Order;

final readonly class AttributeOrderHandler
{
    use DispatchesDomainEvents;

    public function handle(AttributeOrderCommand $command): AttributeOrderResult
    {
        return DB::transaction(function () use ($command): AttributeOrderResult {
            // 1. Load aggregate
            $order = Order::withoutGlobalScopes()->findOrFail($command->orderId);

            // 2. Early return if cannot be attributed
            if (! $order->canBeAttributed()) {
                return new AttributeOrderResult(
                    attribution: null,
                    wasAttributed: false
                );
            }

            // 3. Load promo code (handler responsibility - infrastructure)
            $promoCode = PromoCode::withoutGlobalScopes()
                ->where('workspace_id', $order->workspace_id)
                ->where('code', $order->promo_code_text)
                ->where('status', 'active')
                ->first();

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
