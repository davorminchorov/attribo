<?php

namespace MerchantPortal\NeedsReviewQueue;

use App\Bus\Query;

readonly class GetNeedsReviewOrdersQuery implements Query
{
    public function __construct(
        public int $workspaceId,
        public int $page = 1,
        public int $perPage = 15
    ) {}
}
