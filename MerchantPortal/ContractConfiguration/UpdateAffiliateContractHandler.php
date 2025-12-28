<?php

namespace MerchantPortal\ContractConfiguration;

final readonly class UpdateAffiliateContractHandler
{
    public function handle(UpdateAffiliateContractCommand $command): AffiliateContractDTO
    {
        // Load aggregate (handler responsibility - infrastructure)
        $contract = AffiliateContract::findOrFail($command->contractId);

        // Execute business logic (aggregate responsibility)
        $contract->reconfigure(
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
