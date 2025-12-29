<?php

namespace Tests\Helpers;

use Carbon\Carbon;
use Commission\AffiliateContractRepositoryInterface;
use MerchantPortal\ContractConfiguration\AffiliateContract;

final class FakeAffiliateContractRepository implements AffiliateContractRepositoryInterface
{
    /** @var array<AffiliateContract> */
    private array $contracts = [];

    public function findActiveByAffiliateAndDate(int $affiliateId, Carbon $date): ?AffiliateContract
    {
        foreach ($this->contracts as $contract) {
            if ($contract->affiliate_id === $affiliateId
                && $contract->is_active
                && $date->greaterThanOrEqualTo($contract->valid_from)
                && $date->lessThanOrEqualTo($contract->valid_until)) {
                return $contract;
            }
        }

        return null;
    }

    public function add(AffiliateContract $contract): void
    {
        $this->contracts[] = $contract;
    }

    public function clear(): void
    {
        $this->contracts = [];
    }
}
