<?php

namespace MerchantPortal;

use DateTimeInterface;

final readonly class AffiliateState
{
    public function __construct(
        public ?int $id,
        public int $workspaceId,
        public int $userId,
        public string $displayName,
        public string $status,
        public ?DateTimeInterface $createdAt = null,
        public ?DateTimeInterface $updatedAt = null,
    ) {}

    public static function fromEloquent(Affiliate $affiliate): self
    {
        return new self(
            id: $affiliate->id,
            workspaceId: $affiliate->workspace_id,
            userId: $affiliate->user_id,
            displayName: $affiliate->display_name,
            status: $affiliate->status,
            createdAt: $affiliate->created_at,
            updatedAt: $affiliate->updated_at,
        );
    }

    public function toEloquentArray(): array
    {
        return [
            'workspace_id' => $this->workspaceId,
            'user_id' => $this->userId,
            'display_name' => $this->displayName,
            'status' => $this->status,
        ];
    }
}
