<?php

namespace MerchantPortal\ContractConfiguration;

use App\Bus\Query;

readonly class GetAffiliateContractsQuery implements Query
{
    public function __construct(public int $workspaceId) {}
}
