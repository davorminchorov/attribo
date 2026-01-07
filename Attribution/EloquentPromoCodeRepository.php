<?php

namespace Attribution;

final readonly class EloquentPromoCodeRepository implements PromoCodeRepositoryInterface
{
    public function findActiveByCodeAndWorkspace(string $code, int $workspaceId): ?PromoCodeState
    {
        $model = PromoCode::query()->withoutGlobalScopes()
            ->where('workspace_id', $workspaceId)
            ->where('code', $code)
            ->where('status', 'active')
            ->first();

        if (! $model) {
            return null;
        }

        return new PromoCodeState(
            id: $model->id,
            workspaceId: $model->workspace_id,
            affiliateId: $model->affiliate_id,
            code: $model->code,
            isActive: $model->status === 'active',
        );
    }
}
