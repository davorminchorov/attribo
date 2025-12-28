<?php

namespace Integration\PromoCodeValidation;

use Integration\PromoCode;

final readonly class ValidatePromoCodeHandler
{
    public function handle(ValidatePromoCodeQuery $query): PromoCodeValidationDTO
    {
        $promoCode = PromoCode::where('workspace_id', $query->workspaceId)
            ->where('code', $query->code)
            ->first();

        if (! $promoCode) {
            return new PromoCodeValidationDTO(
                valid: false,
                code: null,
                affiliateId: null,
                message: 'Promo code not found.'
            );
        }

        return new PromoCodeValidationDTO(
            valid: true,
            code: $promoCode->code,
            affiliateId: $promoCode->affiliate_id,
            message: null
        );
    }
}
