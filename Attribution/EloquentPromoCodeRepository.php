<?php

namespace Attribution;

final readonly class EloquentPromoCodeRepository implements PromoCodeRepositoryInterface
{
    public function findActiveByCodeAndWorkspace(string $code, int $workspaceId): ?PromoCode
    {
        return PromoCode::query()->withoutGlobalScopes()()
            ->where('workspace_id', $workspaceId)
            ->where('code', $code)
            ->where('status', 'active')
            ->first();
    }
}
