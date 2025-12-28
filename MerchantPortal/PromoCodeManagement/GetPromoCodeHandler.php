<?php

namespace MerchantPortal\PromoCodeManagement;

final readonly class GetPromoCodeHandler
{
    public function handle(GetPromoCodeQuery $query): PromoCodeDTO
    {
        $promoCode = PromoCode::findOrFail($query->promoCodeId);

        return new PromoCodeDTO(
            id: $promoCode->id,
            workspaceId: $promoCode->workspace_id,
            affiliateId: $promoCode->affiliate_id,
            code: $promoCode->code,
            status: $promoCode->status
        );
    }
}
