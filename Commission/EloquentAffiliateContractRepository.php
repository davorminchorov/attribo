<?php

namespace Commission;

use Carbon\Carbon;
use MerchantPortal\ContractConfiguration\AffiliateContract;

final readonly class EloquentAffiliateContractRepository implements AffiliateContractRepositoryInterface
{
    public function findActiveByAffiliateAndDate(int $affiliateId, Carbon $date): ?AffiliateContract
    {
        return AffiliateContract::query()->withoutGlobalScopes()()
            ->where('affiliate_id', $affiliateId)
            ->where('status', 'active')
            ->where('starts_at', '<=', $date)
            ->where(function ($query) use ($date): void {
                $query->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', $date);
            })
            ->first();
    }
}
