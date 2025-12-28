<?php

namespace MerchantPortal\PromoCodeManagement;

final readonly class UpdatePromoCodeHandler
{
    public function handle(UpdatePromoCodeCommand $command): PromoCodeDTO
    {
        $promoCode = PromoCode::findOrFail($command->promoCodeId);

        $promoCode->update([
            'affiliate_id' => $command->affiliateId,
            'code' => $command->code,
            'status' => $command->status,
        ]);

        return new PromoCodeDTO(
            id: $promoCode->id,
            workspaceId: $promoCode->workspace_id,
            affiliateId: $promoCode->affiliate_id,
            code: $promoCode->code,
            status: $promoCode->status
        );
    }
}
