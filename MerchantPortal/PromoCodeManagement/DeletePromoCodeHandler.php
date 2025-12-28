<?php

namespace MerchantPortal\PromoCodeManagement;

final readonly class DeletePromoCodeHandler
{
    public function handle(DeletePromoCodeCommand $command): void
    {
        // Load aggregate (handler responsibility - infrastructure)
        $promoCode = PromoCode::findOrFail($command->promoCodeId);

        // Execute business logic (aggregate responsibility)
        $promoCode->revoke();
    }
}
