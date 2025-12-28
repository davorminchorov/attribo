<?php

namespace MerchantPortal\ContractConfiguration;

use App\Bus\Query;

readonly class GetAffiliateContractQuery implements Query
{
    public function __construct(public int $contractId) {}
}
