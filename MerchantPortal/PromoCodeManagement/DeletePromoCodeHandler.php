<?php

namespace MerchantPortal\PromoCodeManagement;

final readonly class DeletePromoCodeHandler
{
    public function handle(DeletePromoCodeCommand $command): void
    {
        $promoCode = PromoCode::findOrFail($command->promoCodeId);
        $promoCode->delete();
    }
}
