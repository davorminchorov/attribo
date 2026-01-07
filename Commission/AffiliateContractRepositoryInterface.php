<?php

namespace Commission;

use Carbon\Carbon;
use MerchantPortal\ContractConfiguration\AffiliateContractState;

interface AffiliateContractRepositoryInterface
{
    public function findActiveByAffiliateAndDate(int $affiliateId, Carbon $date): ?AffiliateContractState;
}
