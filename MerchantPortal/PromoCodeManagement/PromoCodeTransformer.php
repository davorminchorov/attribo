<?php

namespace MerchantPortal\PromoCodeManagement;

final readonly class PromoCodeTransformer
{
    public function transform(PromoCodeDTO $dto): array
    {
        return [
            'id' => $dto->id,
            'workspace_id' => $dto->workspaceId,
            'affiliate_id' => $dto->affiliateId,
            'code' => $dto->code,
            'status' => $dto->status,
        ];
    }

    public function transformMany(array $dtos): array
    {
        return array_map(fn ($dto) => $this->transform($dto), $dtos);
    }
}
