<?php

namespace AffiliatePortal\Dashboard;

final readonly class AffiliateDashboardTransformer
{
    public function transform(AffiliateDashboardDTO $dto): array
    {
        return [
            'total_owed' => $dto->totalOwed,
            'active_codes' => $dto->activeCodes,
        ];
    }
}
