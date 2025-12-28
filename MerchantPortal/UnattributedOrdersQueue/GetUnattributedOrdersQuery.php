<?php

namespace MerchantPortal\UnattributedOrdersQueue;

use App\Bus\Query;

readonly class GetUnattributedOrdersQuery implements Query
{
    public function __construct(
        public int $workspaceId,
        public int $page = 1,
        public int $perPage = 15
    ) {}
}
