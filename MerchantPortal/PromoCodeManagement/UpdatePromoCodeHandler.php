<?php

namespace MerchantPortal\PromoCodeManagement;

final readonly class UpdatePromoCodeHandler
{
    public function handle(UpdatePromoCodeCommand $command): PromoCodeDTO
    {
        // Load aggregate (handler responsibility - infrastructure)
        $promoCode = PromoCode::findOrFail($command->promoCodeId);

        // Execute business logic (aggregate responsibility)
        $promoCode->amend(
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
