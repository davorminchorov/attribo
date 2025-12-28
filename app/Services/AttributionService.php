<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderAttribution;
use Illuminate\Support\Facades\DB;
use MerchantPortal\PromoCodeManagement\MerchantPortalPromoCode;

class AttributionService
{
    /**
     * Attempt to attribute an order to an affiliate based on its promo code.
     */
    public function attributeOrder(Order $order): ?OrderAttribution
    {
        if ($order->attribution_status !== 'unattributed' || ! $order->promo_code_text) {
            return null;
        }

        $promoCode = MerchantPortalPromoCode::withoutGlobalScopes()
            ->where('workspace_id', $order->workspace_id)
            ->where('code', $order->promo_code_text)
            ->where('status', 'active')
            ->first();

        if (! $promoCode) {
            return null;
        }

        return DB::transaction(function () use ($order, $promoCode) {
            $attribution = OrderAttribution::create([
                'order_id' => $order->id,
                'promo_code_id' => $promoCode->id,
                'affiliate_id' => $promoCode->affiliate_id,
                'attribution_method' => 'promo_code',
                'attributed_at' => now(),
            ]);

            $order->attribution_status = 'attributed';
            $order->save();

            return $attribution;
        });
    }

    /**
     * Manually attribute an order to an affiliate.
     */
    public function manuallyAttributeOrder(Order $order, \App\Models\Affiliate $affiliate, ?MerchantPortalPromoCode $promoCode = null): OrderAttribution
    {
        return DB::transaction(function () use ($order, $affiliate, $promoCode) {
            // Remove existing attribution if any (though typically it should be unattributed)
            $order->attribution()->delete();

            $attribution = OrderAttribution::create([
                'order_id' => $order->id,
                'promo_code_id' => $promoCode?->id,
                'affiliate_id' => $affiliate->id,
                'attribution_method' => 'manual',
                'attributed_at' => now(),
            ]);

            $order->attribution_status = 'attributed';
            $order->save();

            return $attribution;
        });
    }
}
