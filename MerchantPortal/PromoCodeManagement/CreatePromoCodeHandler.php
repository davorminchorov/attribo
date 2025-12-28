<?php

namespace MerchantPortal\PromoCodeManagement;

final readonly class CreatePromoCodeHandler
{
    public function handle(CreatePromoCodeCommand $command): PromoCodeDTO
    {
        // Execute business logic (aggregate responsibility)
        $promoCode = PromoCode::issue(
            workspaceId: $command->workspaceId,
            affiliateId: $command->affiliateId,
            code: $command->code,
            status: $command->status
        );

        return new PromoCodeDTO(
            id: $promoCode->id,
            workspaceId: $promoCode->workspace_id,
            affiliateId: $promoCode->affiliate_id,
            code: $promoCode->code,
            status: $promoCode->status
        );
    }
}
