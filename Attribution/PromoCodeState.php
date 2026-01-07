<?php

namespace Attribution;

use DateTimeInterface;

final readonly class PromoCodeState
{
    public function __construct(
        public ?int $id,
        public int $workspaceId,
        public int $affiliateId,
        public ?int $campaignId,
        public string $code,
        public string $status,
        public ?DateTimeInterface $createdAt = null,
        public ?DateTimeInterface $updatedAt = null,
    ) {}

    public static function fromEloquent(PromoCode $promoCode): self
    {
        return new self(
            id: $promoCode->id,
            workspaceId: $promoCode->workspace_id,
            affiliateId: $promoCode->affiliate_id,
            campaignId: $promoCode->campaign_id,
            code: $promoCode->code,
            status: $promoCode->status,
            createdAt: $promoCode->created_at,
            updatedAt: $promoCode->updated_at,
        );
    }

    public function toEloquentArray(): array
    {
        return [
            'workspace_id' => $this->workspaceId,
            'affiliate_id' => $this->affiliateId,
            'campaign_id' => $this->campaignId,
            'code' => $this->code,
            'status' => $this->status,
        ];
    }
}
