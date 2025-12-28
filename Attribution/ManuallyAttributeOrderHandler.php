<?php

namespace Attribution;

use App\Bus\DispatchesDomainEvents;
use Illuminate\Support\Facades\DB;
use Integration\Order;

final readonly class ManuallyAttributeOrderHandler
{
    use DispatchesDomainEvents;

    public function handle(ManuallyAttributeOrderCommand $command): ManuallyAttributeOrderResult
    {
        return DB::transaction(function () use ($command): ManuallyAttributeOrderResult {
            // 1. Load aggregate
            $order = Order::withoutGlobalScopes()->findOrFail($command->orderId);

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
