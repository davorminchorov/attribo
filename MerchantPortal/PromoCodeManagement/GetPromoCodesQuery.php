<?php

namespace MerchantPortal\PromoCodeManagement;

use App\Bus\Query;

readonly class GetPromoCodesQuery implements Query
{
    public function __construct(public int $workspaceId) {}
}
