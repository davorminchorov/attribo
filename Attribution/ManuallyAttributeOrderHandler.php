<?php

namespace Attribution;

use Attribution\Events\OrderAttributed;
use Illuminate\Support\Facades\DB;
use Integration\AttributionStatus;
use Integration\Order;

class ManuallyAttributeOrderHandler
{
    public function handle(ManuallyAttributeOrderCommand $command): ManuallyAttributeOrderResult
    {
        return DB::transaction(function () use ($command): ManuallyAttributeOrderResult {
            $order = Order::withoutGlobalScopes()->findOrFail($command->orderId);

            // Remove existing attribution if any
            $order->attribution()->delete();

            // Create new manual attribution
            $attribution = OrderAttribution::create([
                'order_id' => $command->orderId,
                'promo_code_id' => $command->promoCodeId,
                'affiliate_id' => $command->affiliateId,
                'attribution_method' => AttributionMethod::Manual->value,
                'attributed_at' => now(),
            ]);

            // Update order status
            $order->attribution_status = AttributionStatus::Attributed->value;
            $order->save();

            // Dispatch domain event
            event(new OrderAttributed(
                orderId: $order->id,
                attributionId: $attribution->id,
                affiliateId: $attribution->affiliate_id,
                attributionMethod: AttributionMethod::Manual->value,
                occurredAt: new \DateTimeImmutable()
            ));

            return new ManuallyAttributeOrderResult(
                attribution: $attribution
            );
        });
    }
}
