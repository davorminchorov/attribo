<?php

namespace MerchantPortal\PromoCodeManagement;

final readonly class PromoCodeDTO
{
    public function __construct(
        public int $id,
        public int $workspaceId,
        public ?int $affiliateId,
        public string $code,
        public string $status
    ) {}
}
