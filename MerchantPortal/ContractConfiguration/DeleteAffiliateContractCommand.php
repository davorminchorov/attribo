<?php

namespace MerchantPortal\ContractConfiguration;

use App\Bus\Command;

readonly class DeleteAffiliateContractCommand implements Command
{
    public function __construct(public int $contractId) {}
}
