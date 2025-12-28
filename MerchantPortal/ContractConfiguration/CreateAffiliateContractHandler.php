<?php

namespace MerchantPortal\ContractConfiguration;

final readonly class CreateAffiliateContractHandler
{
    public function handle(CreateAffiliateContractCommand $command): AffiliateContractDTO
    {
        // Execute business logic (aggregate responsibility)
        $contract = AffiliateContract::establish(
            workspaceId: $command->workspaceId,
            affiliateId: $command->affiliateId,
            status: $command->status,
            commissionType: $command->commissionType,
            config: $command->config,
            startsAt: $command->startsAt,
            endsAt: $command->endsAt
        );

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
