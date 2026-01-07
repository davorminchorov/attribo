<?php

namespace Commission;

use Carbon\Carbon;
use MerchantPortal\ContractConfiguration\AffiliateContract;
use MerchantPortal\ContractConfiguration\AffiliateContractState;

final readonly class EloquentAffiliateContractRepository implements AffiliateContractRepositoryInterface
{
    public function findActiveByAffiliateAndDate(int $affiliateId, Carbon $date): ?AffiliateContractState
    {
        $model = AffiliateContract::query()->withoutGlobalScopes()
            ->where('affiliate_id', $affiliateId)
            ->where('status', 'active')
            ->where('starts_at', '<=', $date)
            ->where(function ($query) use ($date): void {
                $query->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', $date);
            })
            ->first();

        if (! $model) {
            return null;
        }

        return new AffiliateContractState(
            id: $model->id,
            workspaceId: $model->workspace_id,
            affiliateId: $model->affiliate_id,
            commissionType: $model->commission_type,
            config: $model->config,
            startsAt: $model->starts_at,
            endsAt: $model->ends_at,
        );
    }
}
