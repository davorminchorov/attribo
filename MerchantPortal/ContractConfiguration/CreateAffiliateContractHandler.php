<?php

namespace MerchantPortal\ContractConfiguration;

final readonly class CreateAffiliateContractHandler
{
    public function handle(CreateAffiliateContractCommand $command): AffiliateContractDTO
    {
        $contract = AffiliateContract::create([
            'workspace_id' => $command->workspaceId,
            'affiliate_id' => $command->affiliateId,
            'status' => $command->status,
            'commission_type' => $command->commissionType,
            'config' => $command->config,
            'starts_at' => $command->startsAt,
            'ends_at' => $command->endsAt,
        ]);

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
