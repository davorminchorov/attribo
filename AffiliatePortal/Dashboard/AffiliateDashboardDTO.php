<?php

declare(strict_types=1);

namespace AffiliatePortal\Dashboard;

use Illuminate\Support\Collection;

final readonly class AffiliateDashboardDTO
{
    public function __construct(
        public Collection $totalOwedByCurrency,
        public Collection $activeCodes
    ) {}
}
