<?php

namespace Tests\Helpers;

use Attribution\PromoCode;
use Attribution\PromoCodeRepositoryInterface;

final class FakePromoCodeRepository implements PromoCodeRepositoryInterface
{
    /** @var array<PromoCode> */
    private array $promoCodes = [];

    public function findActiveByCodeAndWorkspace(string $code, int $workspaceId): ?PromoCode
    {
        foreach ($this->promoCodes as $promoCode) {
            if ($promoCode->code === $code
                && $promoCode->workspace_id === $workspaceId
                && $promoCode->is_active) {
                return $promoCode;
            }
        }

        return null;
    }

    public function add(PromoCode $promoCode): void
    {
        $this->promoCodes[] = $promoCode;
    }

    public function clear(): void
    {
        $this->promoCodes = [];
    }
}
