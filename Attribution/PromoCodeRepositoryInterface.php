<?php

namespace Attribution;

interface PromoCodeRepositoryInterface
{
    public function findActiveByCodeAndWorkspace(string $code, int $workspaceId): ?PromoCodeState;
}
