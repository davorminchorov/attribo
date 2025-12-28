<?php

namespace MerchantPortal\ContractConfiguration;

use App\Bus\Command;
use DateTimeImmutable;

readonly class UpdateAffiliateContractCommand implements Command
{
    public function __construct(
        public int $contractId,
        public string $status,
        public string $commissionType,
        public array $config,
        public DateTimeImmutable $startsAt,
        public ?DateTimeImmutable $endsAt
    ) {}
}
