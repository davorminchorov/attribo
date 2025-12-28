<?php

namespace AffiliatePortal\MyCodes;

use MerchantPortal\PromoCodeManagement\PromoCode;

final readonly class GetAffiliatePromoCodesHandler
{
    /**
     * @return array<PromoCodeDTO>
     */
    public function handle(GetAffiliatePromoCodesQuery $query): array
    {
        $promoCodes = PromoCode::query()
            ->where('affiliate_id', $query->affiliateId)
            ->get();

        return $promoCodes->map(fn ($code): PromoCodeDTO => new PromoCodeDTO(
            id: $code->id,
            workspaceId: $code->workspace_id,
            affiliateId: $code->affiliate_id,
            code: $code->code,
            status: $code->status
        ))->all();
    }
}
