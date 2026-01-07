<?php

namespace MerchantPortal\ContractConfiguration;

final readonly class AffiliateContractState
{
    /**
     * @param array<string, mixed> $config
     */
    public function __construct(
        public int $id,
        public int $workspaceId,
        public int $affiliateId,
        public string $commissionType,
        public array $config,
        public ?\DateTimeInterface $startsAt,
        public ?\DateTimeInterface $endsAt,
    ) {}
}
