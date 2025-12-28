<?php

namespace MerchantPortal\ContractConfiguration;

final readonly class AffiliateContractTransformer
{
    public function transform(AffiliateContractDTO $dto): array
    {
        return [
            'id' => $dto->id,
            'workspace_id' => $dto->workspaceId,
            'affiliate_id' => $dto->affiliateId,
            'status' => $dto->status,
            'commission_type' => $dto->commissionType,
            'config' => $dto->config,
            'starts_at' => $dto->startsAt,
            'ends_at' => $dto->endsAt,
        ];
    }

    public function transformMany(array $dtos): array
    {
        return array_map(fn ($dto) => $this->transform($dto), $dtos);
    }
}
