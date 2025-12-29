<?php

namespace AffiliatePortal\Dashboard;

use Illuminate\Support\Collection;

final readonly class AffiliateDashboardDTO
{
    public function __construct(
        public int $totalOwed,
        public Collection $activeCodes
    ) {}
}
