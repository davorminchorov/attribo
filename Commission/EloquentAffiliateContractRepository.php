<?php

namespace Commission;

use DateTimeInterface;
use MerchantPortal\ContractConfiguration\AffiliateContract;
use MerchantPortal\ContractConfiguration\AffiliateContractState;

final readonly class EloquentAffiliateContractRepository implements AffiliateContractRepositoryInterface
{
    public function findActiveByAffiliateAndDate(int $affiliateId, DateTimeInterface $date): ?AffiliateContractState
    {
        $eloquent = AffiliateContract::query()->withoutGlobalScopes()
            ->where('affiliate_id', $affiliateId)
            ->where('status', 'active')
            ->where('starts_at', '<=', $date)
            ->where(function ($query) use ($date): void {
                $query->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', $date);
            })
            ->first();

        if (!$eloquent) {
            return null;
        }

        return AffiliateContractState::fromEloquent($eloquent);
    }
}
