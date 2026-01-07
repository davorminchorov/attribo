<?php

namespace Commission;

final readonly class CommissionEntryState
{
    /**
     * @param array<string, mixed> $ruleSnapshot
     */
    public function __construct(
        public int $id,
        public int $workspaceId,
        public int $affiliateId,
        public int $orderId,
        public string $externalEventId,
        public string $type,
        public string $reason,
        public int $amount,
        public string $currency,
        public \DateTimeInterface $occurredAt,
        public array $ruleSnapshot,
    ) {}
}
