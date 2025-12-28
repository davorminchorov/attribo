<?php

namespace MerchantPortal\ContractConfiguration;

final readonly class GetAffiliateContractHandler
{
    public function handle(GetAffiliateContractQuery $query): AffiliateContractDTO
    {
        $contract = AffiliateContract::findOrFail($query->contractId);

        return new AffiliateContractDTO(
            id: $contract->id,
            workspaceId: $contract->workspace_id,
            affiliateId: $contract->affiliate_id,
            status: $contract->status,
            commissionType: $contract->commission_type,
            config: $contract->config,
            startsAt: $contract->starts_at->toDateTimeImmutable(),
            endsAt: $contract->ends_at?->toDateTimeImmutable()
        );
    }
}
