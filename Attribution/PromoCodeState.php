<?php

namespace Attribution;

final readonly class PromoCodeState
{
    public function __construct(
        public int $id,
        public int $workspaceId,
        public int $affiliateId,
        public string $code,
        public bool $isActive,
    ) {}
}
