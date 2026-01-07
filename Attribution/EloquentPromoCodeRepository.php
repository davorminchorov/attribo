<?php

namespace Attribution;

final readonly class EloquentPromoCodeRepository implements PromoCodeRepositoryInterface
{
    public function findActiveByCodeAndWorkspace(string $code, int $workspaceId): ?PromoCodeState
    {
        $eloquent = PromoCode::query()->withoutGlobalScopes()
            ->where('workspace_id', $workspaceId)
            ->where('code', $code)
            ->where('status', 'active')
            ->first();

        if (!$eloquent) {
            return null;
        }

        return PromoCodeState::fromEloquent($eloquent);
    }
}
