<?php

namespace Commission;

use DateTimeInterface;
use MerchantPortal\ContractConfiguration\AffiliateContractState;

interface AffiliateContractRepositoryInterface
{
    public function findActiveByAffiliateAndDate(int $affiliateId, DateTimeInterface $date): ?AffiliateContractState;
}
