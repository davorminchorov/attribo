<?php

namespace MerchantPortal\ContractConfiguration;

use DateTimeImmutable;

final readonly class AffiliateContractDTO
{
    public function __construct(
        public int $id,
        public int $workspaceId,
        public int $affiliateId,
        public string $status,
        public string $commissionType,
        public array $config,
        public DateTimeImmutable $startsAt,
        public ?DateTimeImmutable $endsAt
    ) {}
}
