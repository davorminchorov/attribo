<?php

namespace MerchantPortal\ContractConfiguration;

final readonly class GetAffiliateContractsHandler
{
    /**
     * @return array<AffiliateContractDTO>
     */
    public function handle(GetAffiliateContractsQuery $query): array
    {
        $contracts = AffiliateContract::where('workspace_id', $query->workspaceId)->get();

        return $contracts->map(fn ($contract): AffiliateContractDTO => new AffiliateContractDTO(
            id: $contract->id,
            workspaceId: $contract->workspace_id,
            affiliateId: $contract->affiliate_id,
            status: $contract->status,
            commissionType: $contract->commission_type,
            config: $contract->config,
            startsAt: $contract->starts_at->toDateTimeImmutable(),
            endsAt: $contract->ends_at?->toDateTimeImmutable()
        ))->all();
    }
}
