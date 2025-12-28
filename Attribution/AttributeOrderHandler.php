<?php

namespace Attribution;

use Illuminate\Support\Facades\DB;
use Integration\AttributionStatus;
use Integration\Order;

class AttributeOrderHandler
{
    public function handle(AttributeOrderCommand $command): AttributeOrderResult
    {
        return DB::transaction(function () use ($command): \Attribution\AttributeOrderResult {
            $order = Order::withoutGlobalScopes()->findOrFail($command->orderId);

            // Check if order can be attributed
            if ($order->attribution_status !== AttributionStatus::Unattributed->value || ! $order->promo_code_text) {
                return new AttributeOrderResult(
                    attribution: null,
                    wasAttributed: false
                );
            }

            // Find active promo code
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

            // Create attribution
            $attribution = OrderAttribution::create([
                'order_id' => $order->id,
                'promo_code_id' => $promoCode->id,
                'affiliate_id' => $promoCode->affiliate_id,
                'attribution_method' => AttributionMethod::PromoCode->value,
                'attributed_at' => now(),
            ]);

            // Update order status
            $order->attribution_status = AttributionStatus::Attributed->value;
            $order->save();

            return new AttributeOrderResult(
                attribution: $attribution,
                wasAttributed: true
            );
        });
    }
}
