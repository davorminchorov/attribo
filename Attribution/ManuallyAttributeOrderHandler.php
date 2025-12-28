<?php

namespace Attribution;

use Illuminate\Support\Facades\DB;
use Integration\AttributionStatus;
use Integration\Order;

class ManuallyAttributeOrderHandler
{
    public function handle(ManuallyAttributeOrderCommand $command): ManuallyAttributeOrderResult
    {
        return DB::transaction(function () use ($command): \Attribution\ManuallyAttributeOrderResult {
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

            return new ManuallyAttributeOrderResult(
                attribution: $attribution
            );
        });
    }
}
