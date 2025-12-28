<?php

namespace MerchantPortal\ContractConfiguration;

use App\Bus\Command;
use DateTimeImmutable;

readonly class CreateAffiliateContractCommand implements Command
{
    public function __construct(
        public int $workspaceId,
        public int $affiliateId,
        public string $status,
        public string $commissionType,
        public array $config,
        public DateTimeImmutable $startsAt,
        public ?DateTimeImmutable $endsAt
    ) {}
}
