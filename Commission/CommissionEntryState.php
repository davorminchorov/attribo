<?php

namespace Commission;

use App\Shared\Currency;
use DateTimeInterface;

final readonly class CommissionEntryState
{
    /**
     * @param array<string, mixed>|null $ruleSnapshot
     */
    public function __construct(
        public ?int $id,
        public int $workspaceId,
        public int $affiliateId,
        public int $orderId,
        public string $externalEventId,
        public string $type,
        public string $reason,
        public int $amount,
        public Currency $currency,
        public DateTimeInterface $occurredAt,
        public ?array $ruleSnapshot = null,
        public ?DateTimeInterface $createdAt = null,
        public ?DateTimeInterface $updatedAt = null,
    ) {}

    public static function fromEloquent(CommissionEntry $entry): self
    {
        return new self(
            id: $entry->id,
            workspaceId: $entry->workspace_id,
            affiliateId: $entry->affiliate_id,
            orderId: $entry->order_id,
            externalEventId: $entry->external_event_id,
            type: $entry->type,
            reason: $entry->reason,
            amount: $entry->amount,
            currency: $entry->currency,
            occurredAt: $entry->occurred_at,
            ruleSnapshot: $entry->rule_snapshot,
            createdAt: $entry->created_at,
            updatedAt: $entry->updated_at,
        );
    }

    public function toEloquentArray(): array
    {
        return [
            'workspace_id' => $this->workspaceId,
            'affiliate_id' => $this->affiliateId,
            'order_id' => $this->orderId,
            'external_event_id' => $this->externalEventId,
            'type' => $this->type,
            'reason' => $this->reason,
            'amount' => $this->amount,
            'currency' => $this->currency->value,
            'occurred_at' => $this->occurredAt,
            'rule_snapshot' => $this->ruleSnapshot,
        ];
    }
}
