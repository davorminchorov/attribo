<?php

namespace MerchantPortal\PromoCodeManagement;

final readonly class GetPromoCodesHandler
{
    /**
     * @return array<PromoCodeDTO>
     */
    public function handle(GetPromoCodesQuery $query): array
    {
        $promoCodes = PromoCode::where('workspace_id', $query->workspaceId)->get();

        return $promoCodes->map(fn ($code): PromoCodeDTO => new PromoCodeDTO(
            id: $code->id,
            workspaceId: $code->workspace_id,
            affiliateId: $code->affiliate_id,
            code: $code->code,
            status: $code->status
        ))->all();
    }
}
