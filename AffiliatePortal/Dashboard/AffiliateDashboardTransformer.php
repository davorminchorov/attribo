<?php

namespace AffiliatePortal\Dashboard;

final readonly class AffiliateDashboardTransformer
{
    public function transform(AffiliateDashboardDTO $dto): array
    {
        return [
            'total_owed_by_currency' => $dto->totalOwedByCurrency->toArray(),
            'active_codes' => $dto->activeCodes->toArray(),
        ];
    }
}
