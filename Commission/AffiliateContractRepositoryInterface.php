<?php

namespace Commission;

use Carbon\Carbon;
use MerchantPortal\ContractConfiguration\AffiliateContract;

interface AffiliateContractRepositoryInterface
{
    public function findActiveByAffiliateAndDate(int $affiliateId, Carbon $date): ?AffiliateContract;
}
